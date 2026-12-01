# WEB_Final_Project

本專案是一個以 Laravel 開發的排球隊管理系統，提供球員管理、賽事管理、比賽紀錄與球員數據統計等功能。

[README 中文版](./README_tw.md) | [README English](./README.md)

## 開始使用（Getting Started）

本文件說明如何建立開發環境並透過 Docker 啟動專案。

### 系統需求（Requirements）

所有開發者都需要安裝：

- [Git](https://git-scm.com/)
- [Docker Desktop](https://www.docker.com/products/docker-desktop/)

Windows 使用者另外建議安裝：

- [WSL2](https://learn.microsoft.com/windows/wsl/)
- Ubuntu（透過 WSL2 安裝）

**注意：** 不需要在本機額外安裝 PHP、Composer、Node.js 或 MySQL。Docker 會透過容器提供並管理這些執行環境。

---

## Windows 開發環境設定（WSL2 + Ubuntu + Docker Desktop）

為了改善 Docker 在 Windows 上存取專案檔案的效能，建議 Windows 使用者透過 WSL2、Ubuntu 與 Docker Desktop 開發。

**重要：請將專案放在 WSL2 的 Linux 檔案系統中，例如 `~/projects/`。不要放在 `/mnt/c/` 或 Windows 的 `C:\Users\...` 目錄中。** 將專案放在 Linux 檔案系統通常能改善 Docker bind mount 的檔案存取效能。

### 1. 安裝 WSL2 與 Ubuntu

1. 在 Windows 搜尋 PowerShell。
2. 以系統管理員身分開啟 PowerShell。
3. 執行：

```powershell
wsl --install -d Ubuntu
```

4. 依照畫面指示完成安裝，並在系統要求時重新啟動電腦。
5. 重新啟動後，開啟 Ubuntu。第一次啟動時，依照提示建立 Linux 使用者名稱及密碼。

檢查 WSL 發行版及版本：

```powershell
wsl -l -v
```

確認 Ubuntu 的 `VERSION` 為 `2`。若不是，執行：

```powershell
wsl --set-version Ubuntu 2
```

> 輸入 Linux 密碼時，終端機不會顯示字元，這是正常現象。

### 2. 更新 Ubuntu 並安裝 Git

在 Ubuntu 終端機執行：

```bash
sudo apt update
sudo apt upgrade -y
sudo apt install git -y
git --version
```

### 3. 安裝 Docker Desktop

1. 從 [Docker Desktop 官方網站](https://www.docker.com/products/docker-desktop/)下載並安裝 Windows 版本。
2. 安裝時使用 WSL 2 backend（若安裝程式提供此選項）。
3. 安裝完成後啟動 Docker Desktop。

### 4. 啟用 Docker Desktop 的 WSL Integration

1. 開啟 Docker Desktop。
2. 進入 **Settings → Resources → WSL Integration**。
3. 啟用 **Enable integration with my default WSL distro**。
4. 找到 Ubuntu，開啟其整合開關。
5. 按下 **Apply & Restart**。

### 5. 確認 Docker 可從 Ubuntu 使用

確認 Docker Desktop 已啟動，再於 Ubuntu 終端機執行：

```bash
docker --version
docker compose version
docker run hello-world
```

若 `hello-world` 成功執行，即代表 Ubuntu 已能透過 Docker Desktop 使用 Docker。

### 6. 使用 VS Code（建議）

1. 在 Windows 安裝 [Visual Studio Code](https://code.visualstudio.com/)。
2. 在 VS Code 安裝 Microsoft 的 **WSL** 擴充功能。
3. 從 Ubuntu 終端機進入專案目錄後，執行 `code .`，即可透過 WSL 開啟專案。

---

## 安裝步驟（Installation）

以下指令以 Windows 使用者在 **Ubuntu（WSL2）終端機**操作為例。macOS 與 Linux 使用者可在自己的終端機執行相同的 Bash 指令。

### 1. 複製專案（Clone the Repository）

```bash
mkdir -p ~/projects
cd ~/projects
git clone https://github.com/kapiso-TW/WEB_Final_Project.git
```

### 2. 進入專案目錄（Enter the Project Directory）

```bash
cd ~/projects/WEB_Final_Project/main
```

**重要：** 後續所有 Docker Compose 指令都必須在 `main` 資料夾中執行，也就是 `compose.yaml` 所在的目錄。

### 3. 設定環境變數（Configure Environment Variables）

複製範例環境設定檔，建立自己的 `.env`：

```bash
cp .env.example .env
```

接著使用編輯器開啟 `main/.env`，確認以下設定：

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=volleyball
DB_USERNAME=volleyball_app
DB_PASSWORD=volleyball_password

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

**設定說明：**

- `DB_HOST=db`：代表 MySQL 服務在 Docker Compose 中的服務名稱。
- `DB_PORT=3306`：代表 Docker 容器之間連線時使用的 MySQL 連接埠。
- 資料庫設定必須與 `compose.yaml` 中的環境變數一致。
- 請勿將 `.env` 上傳至 GitHub；只提交 `.env.example`。
- 若團隊調整了 `.env.example` 或 Compose 設定，請以最新專案設定為準。

### 4. 建立並啟動 Docker 服務（Build and Start Docker Services）

確認 Docker Desktop 已啟動（Windows 使用者），再執行：

```bash
docker compose up -d --build
```

第一次啟動時，Docker 會下載所需基礎映像檔、建立 PHP 應用程式映像檔、建立容器及 Docker 網路，並啟動各項服務。

本專案使用以下服務：

| 服務 | 功能說明 |
|---|---|
| Laravel / PHP-FPM | 執行 Laravel 應用程式並處理 PHP 請求。 |
| Nginx | 作為 Web Server，接收瀏覽器請求並轉交給 PHP-FPM。 |
| MySQL | 儲存應用程式所需的資料。 |
| Node.js / Vite | 安裝前端依賴套件，並編譯 SCSS、JavaScript 等前端資源。 |

### 5. 安裝 PHP 依賴套件（Install PHP Dependencies）

```bash
docker compose exec app composer install
```

Composer 會讀取 `composer.json` 與 `composer.lock`，並將所需依賴套件安裝至 `vendor` 資料夾。

### 6. 設定 Laravel 資料夾權限（Configure Laravel Permissions）

```bash
docker compose exec -u root app sh -lc "chown -R www-data:www-data storage bootstrap/cache"
```

此指令會將 `storage` 與 `bootstrap/cache` 的擁有者設定為 `www-data`，讓 PHP-FPM 能寫入必要檔案。

### 7. 產生 Laravel 應用程式金鑰（Generate the Application Key）

```bash
docker compose exec -u www-data app php artisan key:generate
```

Laravel 會使用這組金鑰進行資料加密及其他安全相關操作。

**注意：**

- 新環境第一次設定時才需要執行。
- 產生後的 `APP_KEY` 會寫入本機 `.env`。
- 請妥善保存，不要隨意更換已經使用中的金鑰。

### 8. 執行資料庫遷移（Run Database Migrations）

```bash
docker compose exec -u www-data app php artisan migrate
```

Laravel 會執行 `database/migrations` 中尚未執行的遷移檔案，建立或更新 MySQL 資料表。開發過程中若新增遷移檔案，也需要再次執行此指令。

### 9. 確認 Docker 服務狀態（Check Docker Services）

```bash
docker compose ps
```

若有服務無法正常運作，可以查看日誌：

```bash
docker compose logs -f
```

按下 `Ctrl + C` 只會停止查看日誌，不會停止 Docker 容器。

### 10. 開啟專案（Open the Application）

所有服務正常運作後，開啟瀏覽器：

- Laravel 網站：http://localhost:8000
- Vite 開發伺服器：http://localhost:5173

---

## 日常開發與更新（Daily Development）

### 啟動系統（Start the System）

```bash
docker compose up -d
```

若修改了 `Dockerfile` 或需要重新建立映像檔：

```bash
docker compose up -d --build
```

### 從 GitHub 更新程式碼（Pull Updates）

在 Git 專案根目錄（`WEB_Final_Project`）執行：

```bash
git pull
```

若 `composer.json` 或 `composer.lock` 有變更，回到 `main` 目錄執行：

```bash
docker compose exec app composer install
```

若新增資料庫遷移檔案，執行：

```bash
docker compose exec -u www-data app php artisan migrate
```

若 `Dockerfile` 有變更，執行：

```bash
docker compose up -d --build
```

### 停止系統（Stop the System）

停止並移除 Docker Compose 建立的容器與網路：

```bash
docker compose down
```

此指令不會刪除專案檔案，也不會刪除儲存在 Docker Volume 中的資料庫資料。

### 暫時停止服務（Temporarily Stop the System）

```bash
docker compose stop
```

### 重新啟動已停止的服務（Restart Stopped Services）

```bash
docker compose start
```

### 查看服務日誌（View Logs）

```bash
docker compose logs -f
docker compose logs -f app
```

可將 `app` 替換成 `nginx`、`db` 或 `node`，查看其他服務的日誌。按下 `Ctrl + C` 可停止查看日誌。

### 查看服務狀態（Check Service Status）

```bash
docker compose ps
```

### 在容器內執行指令（Execute Commands Inside a Container）

```bash
docker compose exec app <command>
```

例如查看 PHP 版本：

```bash
docker compose exec app php -v
```

---

## 注意事項（Important Notes）

- 每位開發者都應建立自己的 `.env` 檔案。
- 請勿將 `.env` 上傳至 GitHub，只需要提交 `.env.example`。
- 除非確定要刪除資料庫及其中的資料，否則請勿執行 `docker compose down -v`。`-v` 會移除 Compose 管理的 named volumes，可能造成資料遺失。
- 第一次設定環境時，需要安裝 Composer 依賴套件、產生 Laravel 金鑰，以及執行資料庫遷移。
- Windows 使用者建議持續在 Ubuntu 的 Linux 檔案系統（例如 `~/projects/`）中開發，不建議從 `/mnt/c/` 執行專案，以避免檔案存取效能下降。
- 不需要在 Ubuntu 中另外安裝 Docker Engine；請使用 Docker Desktop 的 WSL Integration。
- 若拉取更新後發現 `composer.json`、`composer.lock`、資料庫遷移或 `Dockerfile` 有變更，請依照「日常開發與更新」章節執行對應指令。

---

## 專案資訊（Project Information）

**作者：** kapiso  
**日期：** 2026/12/01