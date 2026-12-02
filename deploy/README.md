# TomatoCare deployment

This is a separate application. Do not point the existing crop service at this directory or overwrite its repository. Create a separate GitHub repository and Render service when deployment is requested.

The copied Dockerfile builds Laravel assets, installs CPU PyTorch, downloads the pinned model and verifies model initialization. Runtime starts Nginx, PHP-FPM and loopback FastAPI in one service. The internal inference URL is 127.0.0.1:8001 inside Docker; local development uses 8020/8021. Do not change the internal container port to the local development port.

The adapted render.yaml uses service name tomato-leaf-disease-detection, branch main, SQLite and no persistent disk. Review the proposed service in Render before creating it. Temporary database/account/message loss follows the underlying free-service storage behavior. Administrator environment provisioning remains available; set ADMIN_EMAIL and ADMIN_PASSWORD only in the hosting environment, never in Git. No new GitHub repository or cloud service has been created by this cloning task.

Use Docker runtime, root directory empty, Dockerfile ./Dockerfile, health path /healthz, SESSION_DRIVER=file and CACHE_STORE=file. Startup initializes SQLite, applies additive migrations, generates a key and optionally provisions the administrator. Model files are cached in the image and runtime uses offline model loading.

The derivative has been tested locally with PHP/Python and real browser uploads. Its Linux Docker build and hosting resource capacity have not been independently run here; do not claim the original application's CI results as proof for this modified application. With Docker available, run docker build -t tomatocare-render . and python deploy/smoke_test.py --image tomatocare-render. Verify actual results, including the separate free-sized resource check, before using the hosting setup for a presentation.
