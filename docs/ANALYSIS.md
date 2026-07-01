# บทวิเคราะห์โปรเจค — Monkey Island Quiz/Gacha

> วิเคราะห์เมื่อ 2026-07-01 · ครอบคลุม Performance / Security / Refactor
> Stack: Laravel 12, Blade + Alpine.js, MySQL (prod), Session/Cache = database driver
> สถานะ: **ขึ้น production แล้ว**

---

## 1. สรุปผู้บริหาร (TL;DR)

| ด้าน | สถานะ | ประเด็นใหญ่สุด |
|------|-------|----------------|
| Performance | 🟡 ปรับได้อีกมาก | เกม **reload หน้าใหม่ทั้งหน้าต่อ 1 คำถาม** + session/cache วิ่งผ่าน DB |
| Security | 🔴 มีช่องโหว่ critical กำลัง expose บน prod | **เฉลยรั่วไปฝั่ง client (โกงได้ 100%)**, `.env` มี password จริงใน git, admin ไม่มี role check |
| Refactor | 🟠 ควรทำ | `GameController` เป็น god-class 831 บรรทัด, โค้ดซ้ำหลายจุด, dependency ที่ไม่ได้ใช้ |

---

## 2. Performance — ทำไมตอนตอบคำถามถึงช้า

### 🔴 สาเหตุหลัก: reload หน้าใหม่ทั้งหน้าต่อ 1 คำถาม
แต่ละคำถามเป็น GET `/game/question/{id}` render Blade ใหม่ทั้งหน้า → หลังกด submit ต้องรอ **POST `/game/submit-answer` + โหลดหน้า/asset ใหม่ทั้งหมด**
**ทางแก้:** ให้ `submitAnswer` ส่งข้อมูลคำถามถัดไปกลับมาใน JSON แล้วให้ JS สลับ DOM ทันที (ไม่ reload) → ต่อข้อเหลือ POST เดียว

### 🟠 session + cache เป็น database driver
`SESSION_DRIVER=database`, `CACHE_STORE=database` → ทุก request อ่าน/เขียน session (payload เก็บ array คำถามทั้งเกม ~12KB) ผ่าน DB
**ทางแก้:** ย้ายเป็น **file driver** (ไม่มี Redis) — ตัด DB round-trip ต่อ request

### 🟠 `APP_DEBUG=true` บน production
เพิ่ม overhead (query logging / Ignition) และเสี่ยง leak ข้อมูล
**ทางแก้:** `APP_DEBUG=false` + `config:cache route:cache view:cache` + เปิด OPcache ตอน deploy

### จุดเล็กตอนจบเกม
- `$session->refresh()` query ซ้ำโดยไม่จำเป็น ([GameController.php:522](../app/Http/Controllers/GameController.php#L522))
- `Log::info` ทุกครั้งที่จบเกม ([GameController.php:527](../app/Http/Controllers/GameController.php#L527))
- `Leaderboard::updateRanks()` เป็น query หนัก → พิจารณาทำเป็น queued job
- dependency ที่ไม่ได้ใช้ (Livewire, admin-lte, daisyui) เพิ่มขนาด build

---

## 3. Security — เรียงตามความรุนแรง

| # | ช่องโหว่ | Severity | ตำแหน่ง |
|---|----------|----------|---------|
| 1 | **เฉลยส่งไปฝั่ง client** (`window.gameData.correctAnswer`) — เปิด DevTools อ่านเฉลยได้ → โกง 100% | 🔴 CRITICAL | [question.blade.php:370](../resources/views/game/question.blade.php#L370) |
| 2 | **คะแนน leaderboard ไม่ re-validate ฝั่ง server** + ไม่กัน replay/ยิงมั่ว/race | 🔴 CRITICAL | [GameController.php:783-830](../app/Http/Controllers/GameController.php#L783) |
| 3 | `.env` มี `DB_PASSWORD=123456` + commit ลง git, `APP_DEBUG=true` | 🟠 HIGH | [.env](../.env) |
| 4 | Admin routes มีแค่ `auth,verified` ไม่มี role check (Spatie ติดตั้งแต่ไม่ใช้) | 🟠 HIGH | [web.php:60-71](../routes/web.php#L60) |
| 5 | Player identity spoof ผ่าน cookie `player_code` ที่ไม่เซ็น/ไม่เข้ารหัส | 🟠 HIGH | [GameController.php:381](../app/Http/Controllers/GameController.php#L381) |
| 6 | SQL injection ใน `updateRanks()` SQLite fallback (interpolate ตรง) | 🟠 HIGH | [Leaderboard.php:103-111](../app/Models/Leaderboard.php#L103) |
| 7 | Mass assignment: `total_score`/`correct_answers`/`helper_*` อยู่ใน `$fillable` | 🟡 MEDIUM | [GameSession.php:9](../app/Models/GameSession.php#L9) |
| 8 | ไม่มี rate limiting บน submit-answer / use-helper / gacha draw | 🟡 MEDIUM | [web.php:55-56](../routes/web.php#L55) |
| 9 | ใช้ `rand()` (อ่อน/เดาได้) ในการสุ่ม gacha | 🟡 MEDIUM | [Card.php:104](../app/Models/Card.php#L104) |
| 10 | Debug route `/clear-player` ยังอยู่, import คำถามไม่จำกัดขนาดไฟล์ | 🟢 LOW | [web.php:31-37](../routes/web.php#L31) |

> ⚠️ งานที่แตะ prod โดยตรง (rotate DB password, ลบ `.env` จาก git history, assign admin role) — ผู้ใช้ต้องเป็นผู้รันเอง

---

## 4. Refactor — โครงสร้างที่ควรปรับ

- **`GameController` 831 บรรทัด (god-class)** → แยกเป็น service: `GameSessionService`, `ScoringService`, `HelperService`, `LeaderboardService` (เป้าหมาย controller ~150 บรรทัด)
- **Validation ซ้ำ inline** → ทำ FormRequest (`StartGameRequest`, `SubmitAnswerRequest`, `*NicknameRequest`)
- **`getCurrentPlayer` ซ้ำใน 4 controller** → รวมเป็น middleware `ResolvePlayer` (inject `request()->player`)
- **Magic numbers** (จำนวนข้อ/เวลา/helper) → `config/game.php`
- **Mock answers ในหน้า results** ([GameController.php:756-768](../app/Http/Controllers/GameController.php#L756)) → อ่านจาก `GameSession.answers` จริง
- **Schema ซ้ำ** (`score` vs `total_score`, helper 4 boolean) → รวมเป็น `helpers_used` JSON
- **shuffle คำถามซ้ำ 2 รอบ** ([บรรทัด 161, 232](../app/Http/Controllers/GameController.php#L161)) → คำนวณครั้งเดียว
- **inline CSS/JS ใน Blade** → แยกไป `resources/css/animations.css`

---

## 5. ลำดับการทำที่แนะนำ

1. **Security critical + Performance หลัก (deploy ด่วน):** เฉลยรั่ว (1) + คะแนน re-validate (2) + เลิก full-page reload (Perf) — เป็นการ restructure ชุดเดียวกัน → `APP_DEBUG=false`/`.env` (3) → admin role (4)
2. **Performance เร็ว:** file driver + prod optimizations → ลด query ตอนจบเกม
3. **Security ที่เหลือ:** cookie encrypt (5), SQLi (6), mass assignment / rate limit / RNG (7-9)
4. **Refactor:** แยก service → FormRequests → middleware → schema cleanup

---

## 6. วิธีทดสอบ (Verification)

**Automated (PHPUnit + SQLite in-memory + factories):**
- flow เกม start → ตอบ → จบ → คะแนน leaderboard = จำนวนตอบถูกจริง
- assert response ไม่มี field เฉลยก่อนตอบ; ยิง submit ซ้ำ/ข้ามข้อแล้วคะแนนไม่เพี้ยน
- admin route กันด้วย `role:admin` (403 สำหรับ user ธรรมดา)
- gacha odds ยังถูกต้องหลังเปลี่ยน `random_int`

**Manual:**
- เล่นจริง วัดว่าเวลารอเช็คคำตอบระหว่างข้อลดลง (ไม่มี full reload)
- DevTools ยืนยันอ่านเฉลยล่วงหน้าไม่ได้
- `config:cache` แล้ว file session/cache ทำงาน เกมเล่นจบได้

**Regression:** `./vendor/bin/pint` + test suite เต็ม; ยืนยัน `git ls-files .env` ไม่มีผลลัพธ์
