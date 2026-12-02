# TomatoCare - Tomato Leaf Disease Detection

An independent tomato-only derivative of the existing Laravel/FastAPI crop project. The original `crop-disease-detection` directory is unchanged. This copy has its own database, application key, session cookie, Python environment and model cache. It has no Git remote pointing to the original repository.

## Deploy on Render

Use a **separate repository and separate Render Web Service** for TomatoCare. Keep the existing crop project and its Render service unchanged.

- Runtime: **Docker**; branch: **main** after publishing this project to its own repository.
- Root Directory: empty; Dockerfile: `./Dockerfile`; Docker Command: empty.
- Health Check Path: `/healthz`.
- SQLite, Laravel, Nginx and the internal FastAPI service run in the same container. No separate AI web service is required.
- `SESSION_DRIVER=file` and `CACHE_STORE=file` are already Docker defaults. No manually generated APP_KEY, APP_URL or model API key is required for the default Render domain.
- Optional owner admin: configure `ADMIN_EMAIL`, `ADMIN_PASSWORD` (12+ characters) and `ADMIN_NAME` in Render. Startup creates the configured administrator and never prints the password.

The model is downloaded and warmed during Docker build and cached in the image. Startup creates SQLite, applies migrations and reports model/database readiness before serving predictions. Use the Render HTTPS address on the phone for camera/gallery uploads. Native camera behavior is controlled by the phone/browser; desktop browsers may show a file picker.

`render.yaml` is also provided for Blueprint deployment. The default has temporary SQLite storage, so accounts/messages may reset when a container is replaced; the configured admin is recreated. No new repository, Render service or public URL has been created yet. Windows batch launchers were removed as requested. See [deployment notes](deploy/README.md).

## How a photo is analyzed

1. Sign in, then choose **Take photo** or **Upload photo**. On supported phones the camera input requests the rear camera; desktop browsers may show a file chooser.
2. Preview one centered tomato leaf. The browser applies image orientation, converts the image to JPEG, strips EXIF and resizes it to a maximum side of 1600 pixels. Raw selections above 25 MiB or 60 megapixels are rejected; submitted images must be at most 5 MiB.
3. The service validates the actual image format, dimensions and file contents. Basic usability checks request a retake for undersized, very dark, overexposed, low-detail or heavily blurred photos. These checks are heuristics, not trained plant recognition.
4. The real pretrained MobileNetV2 v1.1 model ranks its ten tomato classes using the matching Hugging Face image processor. Its original 38-class head is retained internally to help flag a strongest match outside tomato. Other crop selections are rejected at both Laravel and FastAPI.
5. Possible matches and original softmax scores appear without leaving the page. Results remain unconfirmed when the global winner is not tomato, the top tomato score is below 60%, or the top two scores differ by less than ten percentage points. The application's extra thresholds are conservative provisional rules; they are not a new calibration study.

Selecting another photo clears the old result. Failed analysis preserves the prepared photo for retry. Camera/gallery buttons and the submit button prevent overlapping submissions. The site supports JPEG, PNG and WebP; export HEIC as JPEG if your browser supplies HEIC. A poor photograph is not diagnosed by a hardcoded disease result.

## Model and scope

- Model: `neghani/plantvillage-mobilenetv2`, revision `77e6d262dca53b818f7ad1d67088700754515639` (v1.1).
- Ten tomato classes: bacterial spot, early blight, late blight, leaf mold, Septoria leaf spot, spider-mite damage, target spot, yellow leaf curl virus, mosaic virus and healthy reference.
- Frameworks: Laravel 12, Blade, Tailwind, SQLite, Python 3.12, FastAPI, PyTorch and Hugging Face Transformers.
- Existing registration/login/logout, public Home/About/Contact and administrator functions are retained with tomato-specific branding.
- Model weights were not retrained or claimed to be custom-trained by this cloning task. It remains a pretrained classification model.

**A working camera flow does not guarantee a correct field diagnosis.** The model cannot reliably confirm plant identity, identify every tomato condition, or analyze arbitrary scenes. It can make confident errors. Results need agricultural confirmation; no disease treatments are invented. See [the real testing report](docs/testing.md), including failures and dataset overlap.

## Administrator

Register your account, then run `php artisan app:make-admin your-real-email-address`. Or configure `ADMIN_EMAIL`, `ADMIN_PASSWORD` (at least 12 characters) and optionally `ADMIN_NAME` in this copy's .env, then run `php artisan app:bootstrap-admin`. Do not use the original project's credentials. The admin dashboard manages account status and stored contact messages; the contact form does not send email.

## Manual commands

```powershell
php artisan migrate
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8020
```

In another terminal:

```powershell
.\ai-service\.venv\Scripts\python.exe -m uvicorn main:app --app-dir ai-service --host 127.0.0.1 --port 8021
```

Tests: `php artisan test`, `.\ai-service\.venv\Scripts\python.exe -m unittest discover -s ai-service -p "test_*.py" -v`, and `.\ai-service\.venv\Scripts\python.exe ai-service/evaluate_tomato.py`. The evaluator uses the committed public-source manifest to restore missing evaluation photos; it records a failed status if any download/inference fails. No dataset images or model weights belong in Git.

See [deployment notes](deploy/README.md) for the adapted Docker setup and [source provenance](docs/source-provenance.json) for the original commit and copied source-file checksums.
