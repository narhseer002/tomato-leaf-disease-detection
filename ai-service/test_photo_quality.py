"""Synthetic pictures here are unit-test fixtures, never model accuracy evidence."""
import unittest
from PIL import Image, ImageFilter
from fastapi import HTTPException
from photo_quality import assess_photo


class PhotoQualityTests(unittest.TestCase):
    def rejects(self, image, phrase):
        with self.assertRaises(HTTPException) as error:
            assess_photo(image)
        self.assertEqual(error.exception.status_code, 422)
        self.assertIn(phrase, error.exception.detail)

    def test_small_photo(self):
        self.rejects(Image.new('RGB', (100, 300)), 'too small')

    def test_dark_photo(self):
        self.rejects(Image.new('RGB', (256, 256), 'black'), 'too dark')

    def test_glare_photo(self):
        self.rejects(Image.new('RGB', (256, 256), 'white'), 'overexposed')

    def test_blank_and_heavily_blurred_photo(self):
        self.rejects(Image.new('RGB', (256, 256), 'green'), 'too little visible detail')
        self.rejects(Image.effect_noise((256, 256), 60).filter(ImageFilter.GaussianBlur(10)).convert('RGB'), 'too little visible detail')

    def test_textured_photo_passes_basic_checks_without_claiming_leaf_detection(self):
        result = assess_photo(Image.effect_noise((300, 300), 60).convert('RGB'))
        self.assertEqual(result['width'], 300)
        self.assertGreater(result['detail'], 8)


if __name__ == '__main__':
    unittest.main()
