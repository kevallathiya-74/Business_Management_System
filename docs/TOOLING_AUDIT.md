# Tooling & Environment Audit

**Project:** Business Management System (BMS)  
**Workspace:** `C:\xampp\htdocs\Business_Management_System`  
**Audit Date:** 2026-12-22  

All versions, licenses, installation paths, and runtime checks below were directly verified from installed files, lockfiles, and command output on this machine.

---

## 1. Agent Plugins, Skills & Orchestration

| Tool / Skill | Type | Verified Version | License | Installation Path | Runtime / Verification Notes |
|---|---|---|---|---|---|
| **Context7 MCP** | Plugin + Skill | `1.0.1` | `MIT` (Upstash, Inc.) | `C:\Users\lkeva\.gemini\config\plugins\context7\`<br>`C:\Users\lkeva\.agents\skills\context7-mcp\SKILL.md` | `plugin.json` (`upstash/context7`); provides `resolve-library-id` and `query-docs` MCP tools. |
| **Swarm** | Built-in Orchestration + Skill | Built-in (Antigravity runtime) | Platform built-in | `C:\Users\lkeva\.gemini\antigravity\builtin\skills\swarm_monitor\SKILL.md` | Active multi-agent board (`swarm`, `read_board`, `post_message`, `swarm_wait`). No standalone plugin manifest. |
| **Ponytail** | Plugin | `5.3.3` (`@dietrichgebert/ponytail`) | `MIT` (Dietrich Gebert) | `C:\Users\lkeva\.gemini\config\plugins\ponytail\` | Verified in `package.json` and `LICENSE`. Skills: `ponytail`, `ponytail-review`, `ponytail-audit`, `ponytail-debt`, `ponytail-gain`, `ponytail-help`. |
| **Caveman** | Plugin | Unversioned (`plugin.json` has no `version` field) | No `LICENSE` file in installed directory | `C:\Users\lkeva\.gemini\config\plugins\caveman\` | Verified `plugin.json`, `rules/AGENTS.md`, and 9 skills (`caveman`, `cavecrew`, `caveman-commit`, `caveman-compress`, `caveman-help`, `caveman-review`, `caveman-stats`, `megacave`, `ultracave`). |
| **UI UX Pro Max** | Plugin | `2.15.0` | `MIT` (Next Level Builder) | `C:\Users\lkeva\.gemini\config\plugins\ui-ux-pro-max\` | Verified in `plugin.json`, `LICENSE`, and `.claude\skills\ui-ux-pro-max\SKILL.md`. Search CLI (`scripts/search.py`) backed by `Python 3.13.0`. |
| **Graphify** | Plugin | `1.0.0` | `Apache-2.0` (Graphify Labs) | `C:\Users\lkeva\.gemini\config\plugins\graphify\` | Verified in `plugin.json` and `LICENSE` (`Graphify-Labs/graphify-antigravity`). |
| **Karpathy Guidelines** | Workspace Skill | Unversioned (`SKILL.md` has no `version` field) | `MIT` (`SKILL.md` frontmatter) | `C:\xampp\htdocs\Business_Management_System\.agents\skills\karpathy-guidelines\SKILL.md` | Verified behavioral guidelines (`Think Before Coding`, `Simplicity First`, `Surgical Changes`, `Goal-Driven Execution`). |
| **Cloudflare Security Audit** | Workspace Skill | Unversioned (`SKILL.md` has no `version` field) | `MIT` (Cloudflare, Inc.) | `C:\xampp\htdocs\Business_Management_System\.agents\skills\security-audit\` | Verified `SKILL.md` and `LICENSE` (`Copyright (c) 2025-2026 Cloudflare, Inc.`). Includes `advise.cjs`, `diff-review/`, `unit-review/`. |
| **Unslop** | Workspace Skill | Unversioned (`SKILL.md` has no `version` field) | `CC-BY-4.0` (Damir Sokolovsky) | `C:\xampp\htdocs\Business_Management_System\.agents\skills\unslop\` | Verified `SKILL.md` and `LICENSE` (Creative Commons Attribution 4.0 International). |
| **Hallmark** | Workspace Skill | `2.0.0` | `MIT` (Hallmark contributors) | `C:\xampp\htdocs\Business_Management_System\.agents\skills\hallmark\` | Verified `version: 2.0.0` in `SKILL.md` frontmatter and `LICENSE`. |

---

## 2. Application Stack & Runtime Environment

| Component | Verified Version | License | Installation / Config Path | Runtime Check Result |
|---|---|---|---|---|
| **Laravel** | `13.48.0` (`v13.48.0` in `composer.lock`) | `MIT` | `C:\xampp\htdocs\Business_Management_System\vendor\laravel\framework\` | `C:\xampp\php\php.exe artisan --version` -> `Laravel Framework 13.48.0` |
| **Blade Lucide Icons** | `2.0.67` (`^2.0` in `composer.json`) | `MIT` | `C:\xampp\htdocs\Business_Management_System\vendor\mallardduck\blade-lucide-icons\` | Verified in `composer.lock` and `vendor/mallardduck/blade-lucide-icons/composer.json` |
| **PHP** | `8.5.13` (CLI, ZTS Visual C++ 2022 x64) | PHP License | `C:\xampp\php\php.exe` | `php -v` -> `PHP 8.5.13 (cli) (built: Nov 18 2026 01:01:49)`. Extensions verified: `bcmath`, `curl`, `fileinfo`, `gd`, `intl`, `mbstring`, `mysqli`, `openssl`, `pdo_mysql`, `Zend OPcache`, `zip`. |
| **MariaDB** | `10.11.19-MariaDB` (Win64 AMD64) | GPLv2 | `C:\xampp\mysql\bin\mysql.exe` | `mysql --version` -> `Ver 15.1 Distrib 10.11.19-MariaDB`. Live TCP query to `127.0.0.1:3306` as `bms_app@localhost` on `business_management_system` succeeded (`SELECT VERSION()` -> `10.11.19-MariaDB`). |
| **Apache** | `2.4.71` (Win64, Apache Lounge VS18) | Apache-2.0 | `C:\xampp\apache\bin\httpd.exe`<br>`C:\xampp\apache\conf\httpd.conf`<br>`C:\xampp\apache\conf\extra\httpd-vhosts.conf` | `httpd.exe -v` -> `Apache/2.4.71 (Win64)`. Port `8088` vhost configured (`DocumentRoot "C:/xampp/htdocs/Business_Management_System/public"`). At audit time, `127.0.0.1:8088` was **not listening** (Apache service not started). |
| **Vite** | `7.3.8` (`^7.0.7` in `package.json`) | `MIT` | `C:\xampp\htdocs\Business_Management_System\node_modules\vite\` | `node_modules\.bin\vite.cmd --version` -> `vite/7.3.8 win32-x64 node-v22.23.5` (`Node v22.23.5`, `npm 10.9.9`). |
| **`@rollup/wasm-node` (Rollup override)** | `4.71.1` (`npm:@rollup/wasm-node@^4.71.0` in `package.json` `overrides`) | `MIT` | `C:\xampp\htdocs\Business_Management_System\node_modules\rollup\` | Verified `version: "4.71.1"` and `license: "MIT"` in `node_modules/rollup/package.json`. Used to avoid Windows native Rollup binary issues. |
| **Tailwind CSS** | `4.3.5` (`^4.0.0` in `package.json`) | `MIT` | `C:\xampp\htdocs\Business_Management_System\node_modules\tailwindcss\` | Verified in `node_modules/tailwindcss/package.json`; integrated via `@tailwindcss/vite` in `vite.config.js`. |
| **Alpine.js** | `3.17.6` (`^3.15.11` in `package.json`) | `MIT` | `C:\xampp\htdocs\Business_Management_System\node_modules\alpinejs\` | Verified in `node_modules/alpinejs/package.json`. |
