# คู่มือ Deploy Production — Monkey Island

> อ้างอิงจาก `docs/ANALYSIS.md` หัวข้อ Security #3 (`.env` มี `DB_PASSWORD=123456`,
> `APP_DEBUG=true`) และ Performance (`APP_DEBUG=true` เพิ่ม overhead บน prod)

## 1. ตั้งค่า `.env` บนเครื่อง production

`.env.example` เป็นเทมเพลตสำหรับ **local dev เท่านั้น** (`APP_ENV=local`,
`APP_DEBUG=true`). ไฟล์ `.env` จริงบน production ต้อง **แก้ไขเองบนเซิร์ฟเวอร์**
(ไม่ commit ลง git) ให้มีค่าอย่างน้อยดังนี้:

```
APP_ENV=production
APP_DEBUG=false
LOG_LEVEL=error
```

**ห้าม** ปล่อย `APP_DEBUG=true` บน production เด็ดขาด — Laravel จะแสดง stack
trace, path เต็ม, ค่าตัวแปร env, และ query log ให้ผู้เยี่ยมชมทุกคนเห็นเมื่อเกิด
error (information disclosure)

## 2. Rotate `DB_PASSWORD` ที่อ่อนแอ (คำเตือนสำคัญ)

พบว่า `.env` บนเครื่องนี้ตั้ง `DB_PASSWORD=123456` ซึ่งเป็นรหัสผ่านที่เดาได้ง่าย
มาก **ต้องเปลี่ยนก่อนขึ้น production จริง (หรือทันทีถ้าขึ้นไปแล้ว)**:

1. สร้างรหัสผ่านใหม่ที่สุ่ม/แข็งแรง (เช่น `openssl rand -base64 32`)
2. เปลี่ยนรหัสผ่านที่ตัว MySQL server (`ALTER USER 'user'@'host' IDENTIFIED BY '...'`
   หรือเทียบเท่าบน managed DB)
3. อัปเดต `DB_PASSWORD` ใน `.env` บนเซิร์ฟเวอร์ (ไม่ใช่ `.env.example`)
4. รัน `php artisan config:clear && php artisan config:cache` เพื่อล้าง config cache เก่า
5. ถ้า `.env` เคย commit ลง git มาก่อน ให้ตรวจ `git log --all --full-history -- .env`
   และพิจารณา purge ออกจาก history (`git filter-repo` หรือเทียบเท่า) รวมถึง revoke/rotate
   credential อื่นที่หลุดไปด้วย — งานนี้ผู้ใช้ต้องเป็นคนตัดสินใจ/รันเอง เพราะกระทบ
   git history ที่แชร์กับทีม

## 3. Production performance optimizations (deploy checklist)

รันทุกครั้งหลัง deploy โค้ดใหม่ (หรือใส่ใน deploy script/CI):

```bash
composer install --no-dev --optimize-autoloader

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force
```

หมายเหตุ:
- `config:cache` จะ "แช่แข็ง" ค่าจาก `.env` เข้า cache — ถ้าแก้ `.env` หลัง deploy
  ต้องรัน `php artisan config:clear` ตามด้วย `config:cache` ใหม่เสมอ มิฉะนั้นค่าเก่าจะยังถูกใช้
- ห้ามรัน `config:cache` ถ้ายังไม่ได้ตั้ง `APP_DEBUG=false` — ค่า debug จะถูกแช่แข็งไปด้วย
- อย่าลืม `php artisan event:cache` ถ้าโปรเจคมี event/listener จำนวนมาก (ปัจจุบันไม่จำเป็นสำหรับโปรเจคนี้)

เมื่อต้องการ rollback / เคลียร์ทั้งหมด:

```bash
php artisan optimize:clear
```

## 4. เปิด OPcache (PHP-FPM / เว็บเซิร์ฟเวอร์)

เปิดใน `php.ini` (หรือไฟล์ `opcache.ini` แยก) ของ production:

```ini
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=192
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.validate_timestamps=0
opcache.revalidate_freq=0
```

`opcache.validate_timestamps=0` แปลว่า OPcache **จะไม่เช็คไฟล์เปลี่ยนแปลงเอง**
ต้องสั่ง reload PHP-FPM (`systemctl reload php8.2-fpm` หรือเทียบเท่า) หรือรัน
`opcache_reset()` ทุกครั้งหลัง deploy โค้ดใหม่ ไม่เช่นนั้นเซิร์ฟเวอร์จะรันโค้ดเก่าค้างอยู่

## 5. Checklist สรุปก่อน/หลัง deploy

- [ ] `.env` บนเซิร์ฟเวอร์: `APP_ENV=production`, `APP_DEBUG=false`
- [ ] `DB_PASSWORD` เปลี่ยนจาก `123456` เป็นรหัสผ่านสุ่ม/แข็งแรง (ดูข้อ 2)
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `php artisan config:cache route:cache view:cache`
- [ ] `php artisan migrate --force`
- [ ] OPcache เปิดใช้งานและ reload หลัง deploy ทุกครั้ง
- [ ] ยืนยันหน้า error จริง (เช่นยิง URL ที่ throw exception) ไม่โชว์ stack trace ให้ผู้ใช้ทั่วไป
- [ ] `.env` ไม่ถูก track ใน git (`git ls-files .env` ต้องไม่มีผลลัพธ์)

> งานที่กระทบ production/credential จริง (เปลี่ยนรหัสผ่าน DB, purge git history,
> ตั้งค่า OPcache บนเซิร์ฟเวอร์จริง) เป็นสิ่งที่ผู้ใช้ต้องดำเนินการเองบนเครื่อง
> production — เอกสารนี้ให้ขั้นตอนไว้อ้างอิงเท่านั้น ไม่ได้รันคำสั่งใดๆ ให้อัตโนมัติ

## 6. Session/Cache driver: `database` → `file`

`.env.example` เปลี่ยน `SESSION_DRIVER` และ `CACHE_STORE` จาก `database` เป็น
`file` แล้ว (เดิมทุก request ต้องอ่าน/เขียนตาราง `sessions`/`cache` ทาง DB
ทุกครั้ง — session payload ของเกมมี array คำถามทั้งเกมอยู่ในนั้น ~12KB/เกม ซึ่ง
หนักเกินความจำเป็นเมื่อไม่มี Redis ให้ใช้)

**ผลกระทบตอน deploy ขึ้น production (สำคัญ):**

- การเปลี่ยน driver **ไม่ได้ migrate ข้อมูล session เดิมที่อยู่ในตาราง `sessions`
  ของ DB มาให้อัตโนมัติ** ผู้เล่นที่กำลังเล่นเกมค้างอยู่ (มี session เก่าใน DB)
  จะพบว่าเกมหายไปทันทีที่ deploy เสร็จ (session ใหม่จะถูกอ่าน/เขียนจากไฟล์แทน)
  ต้องเริ่มเกมใหม่ — **ควร deploy ช่วงที่มีผู้เล่นน้อยที่สุด** เพื่อลดผลกระทบ
- ต้องแน่ใจว่า `storage/framework/sessions/` และ `storage/framework/cache/`
  มีสิทธิ์เขียนให้ผู้ใช้ที่รันเว็บเซิร์ฟเวอร์ (เช่น `www-data`) ก่อน deploy —
  ปกติมากับ `storage/` ทั้งโฟลเดอร์ที่ต้องตั้ง permission ไว้แล้ว แต่ให้ตรวจซ้ำ
  หลัง deploy โค้ดใหม่ (`chmod -R 775 storage` หรือเทียบเท่าตาม deployment เดิม)
- driver `file` **ไม่เหมาะกับการ deploy หลายเครื่อง/หลาย instance พร้อมกัน**
  (load balancer หลาย web server ที่ไม่ได้แชร์ filesystem เดียวกัน) เพราะแต่ละ
  เครื่องจะเห็นไฟล์ session/cache ของตัวเองเท่านั้น ถ้าจะ scale แบบนั้นในอนาคต
  ต้องกลับไปใช้ `database` หรือเปลี่ยนไปใช้ `redis` (ต้องติดตั้ง Redis เพิ่ม)
  ไม่ใช่ `file`

## 7. Queue worker (ต้องรันบน production)

โปรเจคนี้ dispatch queued job อย่างน้อยหนึ่งตัวจาก live path
(`App\Jobs\UpdateLeaderboardRanks`, dispatch จาก
`GameService::updateLeaderboard()` ทุกครั้งที่เกมโหมด ranking จบและมีการบันทึก/
อัปเดตคะแนน leaderboard) โดยใช้ `QUEUE_CONNECTION=database` (ตาราง `jobs` มี
migration อยู่ในโปรเจคแล้ว) — **ถ้าไม่มี queue worker รันอยู่ jobs จะค้างอยู่ใน
ตาราง `jobs` เฉยๆ และคอลัมน์ `leaderboards.rank` จะไม่ถูกคำนวณ/อัปเดตเลย**
(หน้า leaderboard ปัจจุบันยังใช้ได้ปกติเพราะเรียงด้วย `score`/`time_taken`
โดยตรงผ่าน `CacheService::getLeaderboard()`, ไม่ได้อ่านคอลัมน์ `rank`
โดยตรง — แต่ข้อมูล `rank` เองจะไม่ sync)

รันตลอดเวลาบน production (เช่นผ่าน `supervisor` หรือเทียบเท่า ไม่ใช่รันแบบ
foreground แล้วปิด terminal):

```bash
php artisan queue:work --tries=3
```

หมายเหตุ:
- หลัง deploy โค้ดใหม่ (โดยเฉพาะถ้ามีการแก้ job classes) ต้อง restart worker
  ด้วย `php artisan queue:restart` (worker เก่าจะรัน job ค้างที่ค้างอยู่ก่อนจบ
  แล้วปิดตัวเอง — ไม่ใช่ kill ทันที) มิฉะนั้น worker จะยังรันโค้ด job เวอร์ชันเก่าอยู่
- แนะนำตั้ง supervisor ให้ auto-restart worker process ถ้า crash
- จุด dispatch ใช้ `->afterCommit()` แล้ว (job ถูกส่งหลังทรานแซกชันของ
  submit-answer/skip commit สำเร็จเท่านั้น) — ถ้าอนาคตเปลี่ยน `QUEUE_CONNECTION`
  เป็น `redis`/`sqs` พฤติกรรมนี้ยังถูกต้อง ไม่ต้องแก้เพิ่ม

## 8. Admin role (Spatie laravel-permission) — ตั้งค่าและ assign role

Route group `/admin/*` ตอนนี้บังคับ middleware `role:admin` (ดู `routes/web.php`)
นอกเหนือจาก `auth`/`verified` เดิม ผู้ใช้ที่ login ได้อย่างเดียวจะเข้า `/admin/*`
**ไม่ได้แล้ว** ต้องมี role `admin` ผูกกับ user ก่อน

**ข้อกำหนดเบื้องต้น (prerequisite ที่ต้องมีก่อน role นี้จะทำงานได้จริง):**
ตาราง permission ของ Spatie (`roles`, `permissions`, `model_has_roles`,
`model_has_permissions`, `role_has_permissions`) มี migration อยู่ในโปรเจคแล้ว
(`database/migrations/2026_07_02_161327_create_permission_tables.php` — publish
มาจาก package แล้ว ไม่ต้องรัน `vendor:publish` ซ้ำ) แค่รัน migrate ตอน deploy:

```bash
php artisan migrate --force
```

จากนั้นรัน seeder เพื่อสร้าง role `admin` (idempotent — รันซ้ำได้ปลอดภัย,
`RoleSeeder` ใช้ `firstOrCreate` และไม่ assign role ให้ user ใดๆ):

```bash
php artisan db:seed --class=RoleSeeder --force
```

**Assign role `admin` ให้ user จริงบน production** — ต้องทำเองผ่าน `tinker`
(ไม่มีคำสั่งอัตโนมัติ/seeder ที่ assign role ให้ user ใดใน production เพราะ
เป็นการตัดสินใจที่กระทบสิทธิ์เข้าถึงจริง ผู้ใช้ต้องเป็นคนรันเอง):

```bash
php artisan tinker
```

```php
$user = \App\Models\User::where('email', 'admin@example.com')->firstOrFail();
$user->assignRole('admin');
```

ตรวจสอบว่า role ติดแล้ว:

```php
$user->hasRole('admin'); // true
```

ถอด role ออก (เผื่อจำเป็น):

```php
$user->removeRole('admin');
```

หมายเหตุ:
- `role:admin` middleware ถูกลงทะเบียน alias ไว้ใน `bootstrap/app.php`
  (`Spatie\Permission\Middleware\RoleMiddleware`) — ถ้า user ไม่มี role `admin`
  จะได้ `403 Forbidden` เมื่อพยายามเข้า `/admin/*`
- ถ้า deploy หลาย environment (staging/prod) ต้อง assign role แยกกันในแต่ละ
  ฐานข้อมูล — คำสั่ง tinker ด้านบนต้องรันบนแต่ละเครื่อง/แต่ละ DB เอง
- Spatie cache permission ไว้ (ค่า default 24 ชม.) ถ้า assign/remove role แล้ว
  role ยังไม่มีผลทันที ให้รัน `php artisan permission:cache-reset`

## 9. Player cookie encryption transition

`player_code` (ผู้เล่นระบุตัวตนด้วย cookie นี้ ไม่มี login — ดู
`App\Services\PlayerCookieService`) ตอนนี้เข้ารหัสด้วย `Crypt::encryptString()`
เอง (ไม่ใช้ Laravel `EncryptCookies` อัตโนมัติ — ดู `bootstrap/app.php`
`encryptCookies(except: ['player_code'])`) เพื่อป้องกันไม่ให้ใครก็ตามที่รู้/เดา
รหัส player_code ของผู้เล่นคนอื่น (เช่นจากหน้า leaderboard ที่โชว์ player_code
เป็น fallback เวลาไม่มี nickname) เอาไปใส่เป็น cookie ตัวเองแล้วสวมรอยได้ทันที

**ผลกระทบตอน deploy ขึ้น production (สำคัญ):** ผู้เล่นเดิมที่มี cookie
`player_code` แบบ plain-text ค้างอยู่ (จากก่อน deploy ครั้งนี้) จะยังใช้งานได้
ปกติ — `PlayerCookieService::resolve()` มี fallback: ถ้า decrypt cookie ไม่ผ่าน
จะลองมองค่าดิบว่าเป็นรหัส 10 หลักที่ตรงกับผู้เล่นใน DB หรือไม่ ถ้าใช่ จะถือว่า
ผ่านและ **re-issue cookie ใหม่แบบเข้ารหัสให้ทันที** (self-heal) ผู้เล่นจะไม่หลุด/
ไม่ต้องตั้งชื่อเล่นใหม่

ข้อแลกเปลี่ยนที่ต้องรู้: ตราบใดที่ fallback นี้ยังเปิดอยู่ (`PLAYER_LEGACY_COOKIE_FALLBACK=true`
ใน `.env`, default `true`) การเดา/รู้รหัส player_code ดิบ 10 หลักของคนอื่นก็ยัง
สวมรอยได้เหมือนเดิม (พฤติกรรมเท่าของเดิมก่อน patch นี้) — เป็น trade-off ที่ตั้งใจ
เพื่อไม่ให้ผู้เล่นทั้งระบบหลุดพร้อมกันตอน deploy ไม่ได้ปิดช่องโหว่ทันที

**สิ่งที่ต้องทำหลัง deploy:** รอจนครบอายุ cookie เดิม (30 วัน — นานพอที่ผู้เล่น
กลับมาเล่นซ้ำแล้วจะได้ cookie ใหม่แบบเข้ารหัสอัตโนมัติผ่าน self-heal ด้านบน)
แล้วตั้ง `.env` บนเซิร์ฟเวอร์:

```
PLAYER_LEGACY_COOKIE_FALLBACK=false
```

ตามด้วย `php artisan config:clear && php artisan config:cache` จากจุดนี้ cookie
plain-text เดิม (ถ้ายังมีหลงเหลือ) จะใช้ไม่ได้อีกต่อไป ผู้เล่นที่ไม่ได้กลับมาเล่น
ในช่วง 30 วันนั้นจะถูกมองเป็นผู้เล่นใหม่ (ต้องตั้งชื่อเล่นใหม่) — ถือว่ายอมรับได้
เพราะ cookie เดิมก็หมดอายุไปแล้วตามปกติอยู่ดี

## 10. Schema cleanup: `game_sessions.score`/`helper_*` (T4.6)

สอง migration ใหม่รวมคอลัมน์ที่ซ้ำซ้อนใน `game_sessions`
(`docs/ANALYSIS.md` §4 "Schema ซ้ำ") — **มี data migration ในตัว `up()` ให้
รันครั้งเดียวผ่าน `php artisan migrate --force` ตามปกติ ไม่ต้องรันสคริปต์เพิ่ม**:

- `2026_07_04_000001_consolidate_score_columns_in_game_sessions_table.php`
  — คัดลอกค่า `score` เข้า `total_score` เฉพาะแถวที่ `score > total_score`
  (แถว legacy ที่สร้างก่อน T3.3 refactor ซึ่ง `total_score` ยังเป็นค่า default
  0 อยู่) แล้ว drop คอลัมน์ `score` ทิ้ง — โค้ดปัจจุบันใช้ `total_score`
  เป็นหลักอยู่แล้วตั้งแต่ T3.3
- `2026_07_04_000002_consolidate_helpers_into_json_in_game_sessions_table.php`
  — ย้าย 4 คอลัมน์ boolean (`helper_fifty_fifty`, `helper_ask_audience`,
  `helper_extra_time`, `helper_skip`) เข้าคอลัมน์ JSON `helpers_used` ที่มีอยู่
  แล้ว (เดิมไม่ได้ใช้งาน) แล้ว drop ทั้ง 4 คอลัมน์ทิ้ง

**ผลกระทบตอน deploy ขึ้น production (สำคัญ):**

- เกมที่ **กำลังเล่นค้างอยู่ตอน deploy** (แถว `game_sessions` ที่
  `is_completed = false`) จะได้รับผลจาก migration ที่สอง: `helpers_used`
  จะถูกคำนวณจากค่า `helper_*` ล่าสุด ณ ตอนรัน migration แล้วค้าง — helper ที่
  ผู้เล่นใช้ไปหลังจากนั้น (ระหว่าง migration รันจนถึงตอน deploy โค้ดเวอร์ชันใหม่
  เสร็จ) จะไม่ถูกนับถ้าเผลอใช้คั่นกลางช่วง deploy สั้นๆ — เหมือนกับ downtime
  ปกติของการ deploy โค้ดใหม่ทั่วไป ไม่ใช่ปัญหาเฉพาะ migration นี้ แนะนำ deploy
  ช่วงผู้เล่นน้อยเช่นเดียวกับข้อ 6
- Migration ทั้งสองมี `down()` ที่ย้ายข้อมูลกลับได้จริง (`total_score` →
  `score`, `helpers_used` → 4 boolean columns) ทดสอบแล้วบน SQLite — แต่การ
  rollback บน production ควรทำเฉพาะกรณีจำเป็นจริงๆ เพราะ helper ที่ผู้เล่นใช้
  ระหว่างที่ schema ใหม่ใช้งานอยู่ (ถ้ามีการเพิ่ม helper ชนิดใหม่ในอนาคตที่ไม่มี
  boolean column เดิมรองรับ) จะหายไปตอน rollback
- ไม่มี index คลุมคอลัมน์ที่ถูก drop ทั้ง 5 คอลัมน์ (`score`, `helper_*`) ใน
  `2026_01_31_000001_add_performance_indexes.php` จึงไม่ต้อง drop index ก่อน
  ต่างจากบทเรียนใน `2025_08_29_140352_make_subject_id_nullable_in_leaderboards_table.php`
- ตามด้วย `php artisan config:cache` ตามปกติ (ไม่มี config ใหม่ที่เกี่ยวข้องกับ
  migration นี้โดยเฉพาะ)

## 11. Registration hardening (auth ฝั่ง admin/user)

บัญชี user (Breeze) ในโปรเจคนี้มีไว้สำหรับ **admin เป็นหลัก** ไม่ใช่ผู้เล่น
(ผู้เล่นใช้ cookie-based `player_code` ไม่มี login — ดู `App\Models\Player`)
จึงไม่จำเป็นต้องเปิดสมัครสมาชิกสาธารณะทิ้งไว้ตลอดบน production และ
**ไม่ได้เปิดใช้ `MustVerifyEmail`** ในโปรเจคนี้ (เป็นการตัดสินใจโดยตั้งใจ — อย่า
uncomment ใน `App\Models\User`) มาตรการด้านล่างจึงเน้นกัน bot/spam ที่ระดับฟอร์ม
และ rate limit แทน ไม่ใช่การยืนยันตัวตนทางอีเมล

**1) ปิดการสมัครสมาชิกถาวรบน production (แนะนำ):**

ตั้งค่า `.env` บน production หลังสร้างบัญชี admin ที่ต้องการครบแล้ว:

```
REGISTRATION_ENABLED=false
```

`config/auth_registration.php` อ่านค่านี้ — เมื่อปิด ทั้ง `GET /register` และ
`POST /register` จะ redirect ไปหน้า `login` พร้อมข้อความแจ้งเตือน (ไม่ใช่ 404/500
ที่อาจดูเหมือน bug) ผ่าน `App\Http\Middleware\EnsureRegistrationIsEnabled` —
ถ้าต้องสร้างบัญชี admin เพิ่มทีหลัง เปิดชั่วคราวแล้วปิดกลับได้ทุกเมื่อโดยไม่ต้อง
deploy โค้ดใหม่ (แค่แก้ `.env` + `php artisan config:cache`)

**2) Rate limiting (`RateLimiter::for()` ใน `AppServiceProvider`):**

| Route | Limiter | ขีดจำกัด | Key |
|---|---|---|---|
| `POST /register` | `auth-register` | 5 ครั้ง/ชั่วโมง | IP |
| `POST /forgot-password` | `auth-forgot-password` | 3 ครั้ง/ชั่วโมง | IP + email |
| `POST /reset-password` | `auth-reset-password` | 10 ครั้ง/ชั่วโมง | IP + email |
| `POST /login` | (Breeze default, ไม่ได้แก้) | 5 ครั้ง/นาที | email + IP |

การสมัครสมาชิก/ขอ reset password จริงไม่ทำบ่อยกว่านี้อยู่แล้ว ค่าเหล่านี้จึงกัน
สคริปต์ยิงซ้ำ (registration spam / email bombing) ได้โดยไม่กระทบผู้ใช้จริง เกิน
limit จะได้ HTTP 429

**3) Honeypot + time-trap ที่ฟอร์ม `/register` (ไม่มี external service/key):**

`<x-honeypot />` (`resources/views/components/honeypot.blade.php`) render
สองฟิลด์ที่ซ่อนไว้ในฟอร์ม, ตรวจฝั่ง server โดย middleware `human`
(`App\Http\Middleware\VerifyHumanSubmission`):

- **Decoy field** (ชื่อ field มาจาก `config('honeypot.field_name')`, ค่าเริ่มต้น
  `website`) — ซ่อนด้วย absolute off-screen positioning (ไม่ใช่
  `display:none` ตรงๆ ที่ bot ฉลาดบางตัวตรวจจับได้) บวก `aria-hidden`,
  `tabindex="-1"`, `autocomplete="off"` — มนุษย์จริงจะไม่เห็น/ไม่กรอก ถ้ามีค่า
  = bot
- **Time trap** — timestamp ตอน render ฟอร์ม เข้ารหัสด้วย Laravel encrypter
  (`encrypt()`/`decrypt()`, ใช้ `APP_KEY`) ถ้า submit เร็วกว่า
  `config('honeypot.min_seconds')` วินาที (ค่าเริ่มต้น 3 วินาที) หรือ field
  หาย/ถอดรหัสไม่ได้ = bot

ถ้าเข้าเงื่อนไข bot อย่างใดอย่างหนึ่ง จะ **redirect กลับเงียบๆ** (ไม่มี validation
error, ไม่สร้าง user) เพื่อไม่บอกใบ้ bot ว่าเช็กอะไรอยู่ กลไกนี้เป็น middleware
alias ทั่วไป (`->middleware('human')`) เอาไปใช้กับฟอร์มสาธารณะอื่นได้ (เช่น ถ้ามี
ฟอร์ม contact ในอนาคต) โดยไม่ต้องเขียนใหม่ — ดู
`App\Http\Middleware\VerifyHumanSubmission` และ `config/honeypot.php`

**4) Optional upgrade — CAPTCHA จริง:** กลไกข้างต้นไม่ต้องใช้ external service/API
key ใดๆ เหมาะกับสเกลปัจจุบัน ถ้าต้องการป้องกัน bot ที่ซับซ้อนกว่านี้ (เช่น
headless browser ที่จำลอง delay/กรอกฟอร์มแนบเนียน) แนะนำเพิ่ม
[Cloudflare Turnstile](https://developers.cloudflare.com/turnstile/) (ฟรี, ไม่มี
tracking แบบ reCAPTCHA) — ต้องสมัคร site key/secret key เองแล้วเพิ่ม widget ใน
`register.blade.php` + ตรวจ token ฝั่ง server ก่อน `store()` — ยังไม่ทำในรอบนี้
เพราะยังไม่มี key และ scope งานนี้ตั้งใจให้ไม่พึ่ง service ภายนอก

**5) อื่นๆ ที่ตรวจแล้วว่าเรียบร้อยอยู่แล้ว (ไม่ต้องแก้):**

- Password rules ใช้ `Illuminate\Validation\Rules\Password::defaults()`
  (Breeze default: min 8 ตัวอักษร) ทั้งที่ register และ reset-password —
  ไม่ได้เพิ่ม `->uncompromised()` เพราะเรียก Have I Been Pwned API ภายนอก
  (ผิด constraint "ไม่มี key/external service" ของงานนี้)
- `AuthenticatedSessionController::store()` เรียก
  `$request->session()->regenerate()` หลัง login (ป้องกัน session fixation)
  — Breeze default, ไม่ได้แก้
- `RegisteredUserController::store()` สร้าง `User` โดยไม่ assign role ใดๆ
  (Spatie `HasRoles` แต่ไม่เรียก `assignRole()`) — สมัครสมาชิกใหม่จะไม่มี role
  แอดมินโดยอัตโนมัติเด็ดขาด ต้องให้ admin ที่มีอยู่แล้ว assign role เองทีหลัง
  ผ่าน Spatie permission (ดู §8 ด้านบน)
