"""Conservative photo usability checks. These do not identify plants or diagnose disease."""
import numpy as np
from fastapi import HTTPException
from PIL import Image


def assess_photo(image):
    if min(image.size) < 224:
        raise HTTPException(422, 'This photo is too small. Take a closer, focused photo at least 224 pixels on each side.')
    thumb = image.copy()
    thumb.thumbnail((384, 384), Image.Resampling.LANCZOS)
    gray = np.asarray(thumb.convert('L'), dtype=np.float32)
    brightness = float(gray.mean())
    spread = float(np.percentile(gray, 95) - np.percentile(gray, 5))
    laplacian = gray[1:-1, :-2] + gray[1:-1, 2:] + gray[:-2, 1:-1] + gray[2:, 1:-1] - 4 * gray[1:-1, 1:-1]
    detail = float(laplacian.var())
    if brightness < 25:
        raise HTTPException(422, 'This photo is too dark. Retake it in natural light without covering the leaf.')
    if brightness > 245:
        raise HTTPException(422, 'This photo is overexposed. Move out of glare and retake the leaf photo.')
    if spread < 18 or detail < 8:
        raise HTTPException(422, 'This photo is blurry or has too little visible detail. Clean the lens, hold steady and focus on one tomato leaf.')
    return {'width': image.width, 'height': image.height, 'brightness': round(brightness, 2), 'detail': round(detail, 2)}
