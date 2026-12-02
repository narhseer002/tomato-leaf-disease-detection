"""Real-photo checks for TomatoCare; records failures, retakes and uncertain results honestly."""
import argparse
import csv
import hashlib
import json
import shutil
import urllib.request
from pathlib import Path

import main
from fastapi import HTTPException

ROOT = main.BASE_DIR.parent
CACHE = main.BASE_DIR / '.model-cache/tomato-evaluation'
RECORDS = main.BASE_DIR / 'evaluation'


def sha(data):
    return hashlib.sha256(data).hexdigest()


def prepare(source):
    samples = []
    catalogue = source / 'ai-service/evaluation/crop-catalogue/predictions.csv'
    with catalogue.open(encoding='utf8', newline='') as stream:
        rows = list(csv.DictReader(stream))
    for row in rows:
        if row['crop'] != 'tomato':
            continue
        path = source / 'ai-service/.model-cache/crop-catalogue' / (sha(row['source_path'].encode())[:24] + Path(row['source_path']).suffix.lower())
        samples.append({'expected_label': row['expected_label'], 'source': row['url'], 'sha256': row['sha256'], 'domain': 'PlantVillage lab', 'old_path': str(path)})
    field = source / 'ai-service/.model-cache/field-training/manifest.csv'
    with field.open(encoding='utf8', newline='') as stream:
        rows = [row for row in csv.DictReader(stream) if row['origin'] == 'plantdoc_field_web' and row['label'].startswith('Tomato___')]
    for label in sorted({row['label'] for row in rows}):
        for row in [row for row in rows if row['label'] == label][:4]:
            samples.append({'expected_label': label, 'source': row['source'], 'sha256': row['sha256'], 'domain': 'PlantDoc field/web', 'old_path': str((field.parent / row['path']).resolve())})
    # Negative controls are real other-crop photos, not fake disease labels.
    with catalogue.open(encoding='utf8', newline='') as stream:
        other = list(csv.DictReader(stream))
    for crop in ['maize', 'apple', 'potato', 'pepper']:
        row = next(row for row in other if row['crop'] == crop)
        path = source / 'ai-service/.model-cache/crop-catalogue' / (sha(row['source_path'].encode())[:24] + Path(row['source_path']).suffix.lower())
        samples.append({'expected_label': row['expected_label'], 'source': row['url'], 'sha256': row['sha256'], 'domain': 'Other-crop control', 'old_path': str(path)})
    for index, sample in enumerate(samples):
        sample['sample_id'] = f'tomato-check-{index+1:03d}'
        sample['cache_name'] = sample['sha256'] + '.jpg'
        target = CACHE / sample['cache_name']
        old = Path(sample.pop('old_path'))
        if old.exists():
            data = old.read_bytes()
            if sha(data) != sample['sha256']:
                raise ValueError('Source photo checksum changed')
            target.write_bytes(data)
    (RECORDS / 'tomato-manifest.json').write_text(json.dumps({'samples': samples, 'overlap': 'PlantVillage and PlantDoc are declared pretrained-model training sources. This is not independent accuracy verification.'}, indent=2))
    return samples


def run():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('--source-project', type=Path, default=ROOT.parent / 'crop-disease-detection')
    args = parser.parse_args()
    CACHE.mkdir(parents=True, exist_ok=True)
    RECORDS.mkdir(parents=True, exist_ok=True)
    status_path = RECORDS / 'status.json'
    status_path.write_text(json.dumps({'status': 'running'}))
    manifest = RECORDS / 'tomato-manifest.json'
    samples = json.loads(manifest.read_text())['samples'] if manifest.exists() else prepare(args.source_project)
    import torch
    torch.set_num_threads(2)
    main.get_classifier()
    rows = []
    for sample in samples:
        path = CACHE / sample['cache_name']
        if not path.exists():
            with urllib.request.urlopen(sample['source'], timeout=30) as response:
                data = response.read(main.MAX_BYTES + 1)
            if sha(data) != sample['sha256']:
                raise ValueError('Downloaded source photo checksum mismatch')
            path.write_bytes(data)
        data = path.read_bytes()
        if sha(data) != sample['sha256']:
            raise ValueError('Cached photo checksum mismatch')
        row = {**sample, 'predicted_label': '', 'confidence': '', 'uncertain': True, 'retake': False, 'correct': False, 'reason': ''}
        try:
            result = main.classify(data, 'tomato')
            row.update(predicted_label=result['label'], confidence=result['confidence'], uncertain=result['uncertain'],
                       correct=result['label'] == sample['expected_label'], reason=result.get('uncertainty_reason') or '')
        except HTTPException as exc:
            if exc.status_code != 422:
                raise
            row.update(retake=True, reason=exc.detail)
        rows.append(row)
    summary = {}
    for domain in sorted({row['domain'] for row in rows}):
        selected = [row for row in rows if row['domain'] == domain]
        accepted = [row for row in selected if not row['uncertain'] and not row['retake']]
        summary[domain] = {'total': len(selected), 'retake': sum(row['retake'] for row in selected),
                           'classified': sum(not row['retake'] for row in selected),
                           'correct_top1': sum(row['correct'] for row in selected),
                           'unconfirmed': sum(row['uncertain'] and not row['retake'] for row in selected),
                           'accepted_possible_matches': len(accepted), 'accepted_correct': sum(row['correct'] for row in accepted)}
    with (RECORDS / 'predictions.csv').open('w', newline='', encoding='utf8') as stream:
        writer = csv.DictWriter(stream, fieldnames=list(rows[0]), lineterminator='\n')
        writer.writeheader(); writer.writerows(rows)
    report = {'model': main.MODEL_ID, 'revision': main.MODEL_REVISION, 'domains': summary,
              'limitations': 'Small previously observed source-labeled laboratory and field/web collection. Both sources were used in pretraining. No independent plant-level split or expert relabeling. Basic quality checks are not a leaf detector. Do not claim field accuracy from this check.',
              'application_thresholds': {'minimum_score': 0.60, 'minimum_top_two_margin': 0.10, 'global_winner_must_be_tomato': True}}
    (RECORDS / 'report.json').write_text(json.dumps(report, indent=2))
    status_path.write_text(json.dumps({'status': 'completed', 'images': len(rows)}))
    print(json.dumps(summary, indent=2), flush=True)


if __name__ == '__main__':
    try:
        run()
    except Exception as exc:
        RECORDS.mkdir(parents=True, exist_ok=True)
        (RECORDS / 'status.json').write_text(json.dumps({'status': 'failed', 'error': f'{type(exc).__name__}: {exc}'}))
        raise
