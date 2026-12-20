# Profile Refresh

By Firstname Lastname

This is a small service that keeps creator profile data fresh. It fetches a profile, such as madison420ivy, from an upstream platform, stores the like count, and refreshes it on a schedule. It also reproduces a real-world style incident where profiles went stale or empty while every job looked successful, and shows how I fixed it.

> Status: this README describes the finished build. The commands start working as build tickets PRF-1 to PRF-15 land. PRF-14 removes this note.


## What you need

Only Docker Desktop. You do not need PHP, Composer, Node or MySQL on your machine. Everything runs inside containers.

- Docker Desktop 4 or newer, running.
- About 4 GB of free disk space for the images.
- Ports 80 and 3306 free on localhost. If one is busy, see Troubleshooting.

## Quick start

```sh
unzip Firstname_Lastname.zip
cd Firstname_Lastname
docker compose up
```

The first start builds the images and installs everything, so it takes several minutes. You will see an `init` container run setup steps and exit, then the app, Horizon and the scheduler start. When you see a line like this, it is ready:

```text
init-1  exited with code 0
```

Later starts take seconds. To run it in the background, use `docker compose up -d` instead.
