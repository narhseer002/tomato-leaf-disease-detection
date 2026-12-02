# TomatoCare real testing report - 2 December 2026

This report describes real predictions from the dedicated tomato application. No predictions or percentages were invented.

## Real-image checks

| Source group | Photos | Retake requested | Classified | Top-1 matched source label | Unconfirmed | Stronger possible matches | Correct stronger matches |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Other-crop control | 4 | 0 | 4 | 0 | 4 | 0 | 0 |
| PlantDoc field/web | 32 | 4 | 28 | 16 | 21 | 7 | 6 |
| PlantVillage lab | 30 | 0 | 30 | 29 | 1 | 29 | 28 |

The collection contains 62 real tomato photographs (30 laboratory and 32 field/web) plus four real photographs of other crops used as negative controls. Source URLs, original labels and SHA-256 checksums are in [the manifest](../ai-service/evaluation/tomato-manifest.json). Individual outcomes, including errors and retake reasons, are in [predictions.csv](../ai-service/evaluation/predictions.csv); [report.json](../ai-service/evaluation/report.json) records the summary.

The raw images were passed through the actual MobileNetV2 classifier with the matching preprocessing, photo-quality checks and tomato-only ranking. They were not mocked. JPEG compression/resizing in the browser is separately exercised by end-to-end browser tests; this table uses original source bytes.

## Interpretation and limitations

The four other-crop controls all remained unconfirmed. This does not prove the system can recognize all wrong crops, non-leaf objects or arbitrary photographs. Basic quality heuristics cannot replace a trained leaf/object detector.

On field/web photos the service requested four retakes and left 21 classified photos unconfirmed. Seven had stronger possible matches, six matching their source labels and one wrong. It is not acceptable to call this independently verified field accuracy: the sample is small, previously observed, not plant-separated, not newly expert-labeled, and PlantVillage/PlantDoc were used by the publisher to train the pretrained model. Some conditions have laboratory examples only. The stronger-match count measures a chosen provisional abstention policy, not certified diagnostic reliability.

The application intentionally shows uncertainty and retake guidance. More independent, expert-verified phone photos are needed before claims about farm performance. No new training, increased accuracy, or reliable treatment recommendation is claimed by this derivative.

## Reproduction

Run `.\ai-service\.venv\Scripts\python.exe ai-service/evaluate_tomato.py` from the project root. Once the manifest exists, missing photos are restored from their public URLs and checksums are verified; the original project directory is not required for inference or evaluation. A failed run updates status.json to failed; do not mistake an older report for a fresh success.

Synthetic dark/blank/noise fixtures are used only for unit tests and browser validation, never to calculate real-image classification results. A resized derivative of one real leaf photograph is used only to check 4000-pixel phone-photo preparation, not as an additional benchmark image.

## Application verification

28 Laravel tests passed (158 assertions); 15 Python tests passed and one optional model-integration test was skipped. Separately, all 66 real-photo checks completed. The production assets built successfully, Blade views compiled, Composer validation passed, and Composer reported no known security advisories after the copied dependencies were patched in this project only.

Isolated Chrome checks exercised real registration/login/logout, camera and gallery file-input paths, real FastAPI prediction, phone-style 390px layout, duplicate-submit protection, a 4000-pixel real-photo derivative resized to at most 1600 pixels, a dark synthetic validation fixture rejected with a retake message, a successful retry, and clearing the previous result when a new photo is selected. Native physical phone-camera hardware was not available to test; the capture input requests the rear camera and actual behavior depends on the phone/browser. No cloud deployment or Linux container-capacity success is claimed here.

The temporary browser test account was removed afterward. Source-file hashes confirm that the original crop project was not edited; see original-source-verification.json. Runtime dependencies and model cache are physically separate copies.
