# WEB_Final_Project

Laravel 排球隊管理系統。PHP、Composer、Node.js、MySQL 都在 Docker 裡，本機不用另外安裝，也不要在 Ubuntu 再裝 Docker Engine。

所有 `./` 指令都在 **Ubuntu 終端機**執行，不要在 PowerShell 執行。專案放在 Ubuntu 家目錄下即可（例如 `~/projects` 或你自己的資料夾）。不要放在 `/mnt/c/`。日常指令都在 `main/`（與 `compose.yaml` 同一層）執行。

## 1. Windows：安裝 Ubuntu

系統管理員 PowerShell：

```powershell
wsl --install -d Ubuntu
wsl -l -v
```

`VERSION` 必須是 `2`。若是 `1`：`wsl --set-version Ubuntu 2`。第一次開啟 Ubuntu 時建立帳號與密碼。

## 2. Ubuntu：安裝 Git

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install git -y
```

## 3. Windows：安裝 Docker Desktop

先能打開 Ubuntu，再安裝 [Docker Desktop](https://www.docker.com/products/docker-desktop/)（Windows 版，WSL 2 backend）。

啟動後到 **Settings → Resources → WSL Integration**：

- 開啟 **Enable integration with my default WSL distro**
- 打開 **Ubuntu** 的開關
- **Apply & Restart**

## 4. Ubuntu：確認 Docker

Docker Desktop 要保持開啟。

```bash
docker --version
docker compose version
docker run hello-world
```

失敗時：確認 Desktop 正在跑、Ubuntu 整合已開，關掉 Ubuntu 視窗重開再試。

## 5. 取得專案並第一次啟動

`main/` 內要有 `compose.yaml`、`first_time.sh`、`start.sh`、`stop.sh`。

```bash
git clone https://github.com/kapiso-TW/WEB_Final_Project.git
cd WEB_Final_Project/main
chmod +x first_time.sh start.sh stop.sh
./first_time.sh
```

腳本會建立 `.env`（`APP_ENV=local`、MySQL `DB_HOST=db`）、啟動容器、`composer install`、產生 `APP_KEY`、`migrate --seed`。

- 網站：http://localhost:8000
- Vite：http://localhost:5173

要用 AI 分析時，在 `main/.env` 填 `GEMINI_API_KEY`，再執行 `./start.sh`。

## 6. 日常起停

```bash
cd /你的路徑/WEB_Final_Project/main
./start.sh
./stop.sh
```

`stop.sh` 會停掉容器並保留資料庫。不要執行 `docker compose down -v`。不要手動 `chown www-data`，也不要用 `www-data` 執行 `key:generate`。
