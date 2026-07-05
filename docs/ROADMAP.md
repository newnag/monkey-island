# แผนพัฒนาต่อ — Monkey Island Quiz/Gacha

> วิเคราะห์เมื่อ 2026-07-05 · ต่อยอดจาก [ANALYSIS.md](ANALYSIS.md) (remediation รอบ 2026-07 ทำเสร็จแล้ว — ไม่เสนอซ้ำในเอกสารนี้)
> ครอบคลุม: บั๊กที่พบใหม่ / ปรับปรุงฟังก์ชันเดิม / ฟีเจอร์ที่ควรเพิ่ม / Testing
> Stack: Laravel 12, PHP 8.2, Blade + Alpine.js 3 + Tailwind 3, PHPUnit, database queue (**ยังไม่มี scheduler**)

---

## 1. สรุปผู้บริหาร (TL;DR)

| ด้าน | สถานะ | ประเด็นใหญ่สุด |
|------|-------|----------------|
| บั๊กที่พบใหม่ | 🔴 มี 2 จุดที่ฟีเจอร์ admin ใช้งานจริงไม่ได้ | **Excel import เป็น stub นำเข้าอะไรไม่ได้เลย**, แก้ไขคำถามแล้วรูปภาพหาย/ไฟล์กำพร้า |
| ฟังก์ชันเดิม | 🟠 ควรปรับ | gacha 10 ครั้ง = โหลดการ์ดทั้งตาราง 10 รอบ, เกมค้างหายถ้า session หลุด, helper "ถามผู้ชม" เฉลยกลายๆ |
| ฟีเจอร์ใหม่ | 🟡 มีช่องให้ต่อยอดชัดเจน | **เพิ่มการ์ดใหม่ต้อง deploy เท่านั้น** (ไม่มี admin CRUD), ไม่มี scheduler เก็บกวาด session ค้าง, gacha ยังฟรีไม่จำกัด |
| Testing | 🟡 มีช่องโหว่ | ไม่มี HTTP test ของ gacha/cards/quit และไม่มี admin CRUD behavior test (ถ้ามีจะจับบั๊ก 2 ตัวแรกได้) |

**Top-5 ที่ควรทำก่อน**

1. 🔴 แก้ Excel import ที่เป็น stub (§2.1)
2. 🔴 แก้หน้าแก้ไขคำถามที่ field ไม่ตรงคอลัมน์ — รูปหาย/ไฟล์กำพร้า (§2.2)
3. 🟠 Admin CRUD สำหรับ Cards (§4.1)
4. 🟠 Scheduler + เก็บกวาด session ค้าง (§4.2)
5. 🟠 ประสิทธิภาพ/atomicity ของ gacha draw (§3.1)

---

## 2. บั๊กที่พบใหม่ระหว่างวิเคราะห์ — ควรแก้ก่อนเพิ่มฟีเจอร์

| # | ปัญหา | Severity | ตำแหน่ง |
|---|-------|----------|---------|
| 2.1 | **Excel import เป็น stub — นำเข้าคำถามไม่ได้เลย** | 🔴 CRITICAL | [QuestionsImport.php:13-18](../app/Imports/QuestionsImport.php#L13) |
| 2.2 | **หน้าแก้ไขคำถามอ้างคอลัมน์ที่ไม่มีจริง** — รูปที่อัปโหลดใหม่กลายเป็นไฟล์กำพร้า, ลบรูปไม่ทำงาน | 🔴 CRITICAL | [QuestionController.php:139-164](../app/Http/Controllers/Admin/QuestionController.php#L139) |
| 2.3 | Route export-all ถูก resource route บังไว้ (404) + ไม่มีปุ่ม export ใน UI | 🟠 HIGH | [web.php:66-69](../routes/web.php#L66) |
| 2.4 | Filter หน้า leaderboard มีตัวเลือกที่ไม่มีวันเจอข้อมูล | 🟠 HIGH | [leaderboard.blade.php:23-40](../resources/views/game/leaderboard.blade.php#L23) |
| 2.5 | `quitGame` ไม่เช็คเจ้าของ/สถานะ session | 🟠 HIGH | [GameController.php:232-241](../app/Http/Controllers/GameController.php#L232) |
| 2.6 | หน้า admin วิชาแสดงสถิติ difficulty ที่เป็น 0 ตลอดกาล | 🟡 MEDIUM | [subjects/show.blade.php:93-101](../resources/views/admin/subjects/show.blade.php#L93) |
| 2.7 | หน้า results แสดง "เวลาที่ใช้" เป็น 00:00 เสมอ (อ่านคอลัมน์ที่ไม่มีจริง) | 🟡 MEDIUM | [results.blade.php:60](../resources/views/game/results.blade.php#L60) |

### 2.1 🔴 Excel import เป็น stub (Effort: M)
`QuestionsImport::model()` return `new Question([])` เปล่าๆ — ทุก row ที่นำเข้าจะพยายาม insert ค่าว่างแล้วตายที่ NOT NULL `question_text` ถูก catch แล้วโชว์เป็น error ทั่วไป ผู้ใช้เห็นแค่ "เกิดข้อผิดพลาด" โดยไม่รู้ว่าฟีเจอร์นี้ไม่เคยทำงานได้เลย แถม controller ส่ง `subject_id` เข้า constructor ที่ไม่มีอยู่ (PHP ทิ้ง argument เงียบๆ) ([QuestionController.php:203](../app/Http/Controllers/Admin/QuestionController.php#L203)) — UI ฝั่ง modal มีครบทุกอย่างแล้ว ([questions/index.blade.php:258](../resources/views/admin/questions/index.blade.php#L258)) และ cap 5MB มีแล้ว (supersede ข้อ 10 ใน ANALYSIS.md เดิม — cap ทำแล้ว แต่ตัว importer ยังไม่ได้เขียน)
**ทางแก้:** เขียน importer จริง — รับ `subject_id` ผ่าน constructor, ใช้ `WithHeadingRow` + `WithValidation` map คอลัมน์ → `question_text/option_a-d/correct_answer`, จำกัดจำนวน row, รายงาน row ที่ถูก skip, และเรียก `CacheService::clearSubjectCache()` หลัง import (ดู §3.5)

### 2.2 🔴 แก้ไขคำถามแล้วข้อมูล/ไฟล์ภาพหาย (Effort: S)
`update()` validate และ store ฟิลด์ `image` + `explanation` แต่ตาราง `questions` มีแค่ `image_path` และไม่มี `explanation` — ทั้งสอง key ไม่อยู่ใน `$fillable` ([Question.php:9-19](../app/Models/Question.php#L9)) ผลคือ:
- อัปโหลดรูปใหม่ตอนแก้ไข → ไฟล์ถูก store ลง disk แต่**ไม่เคยถูกผูกกับคำถาม** (ไฟล์กำพร้าสะสม)
- ติ๊ก "ลบรูป" → เช็ค `$question->image` ที่เป็น null เสมอ เงื่อนไขไม่เข้า `image_path` ไม่ถูกล้าง
- ขณะที่ `store()`/`destroy()` ใช้ `image_path` ถูกต้อง — บั๊กนี้เกิดเฉพาะ `update()`

**ทางแก้:** เปลี่ยน `update()` ให้ใช้ `image_path` ให้ตรงกับ `store()` และตัด `explanation` ออก (หรือเพิ่มคอลัมน์ถ้าตั้งใจจะมีฟีเจอร์เฉลยอธิบาย)

### 2.3 🟠 Route export-all โดน shadow + ไม่มีทางเข้าใน UI (Effort: S)
`GET questions/export/{subject?}` ลงทะเบียน**หลัง** `Route::resource('questions')` — กรณีไม่ระบุวิชา URL `questions/export` จะ match `questions/{question}` ก่อน → route-model binding หา Question id "export" ไม่เจอ → 404 (กรณีระบุวิชายังใช้ได้) และไม่มี view ไหนลิงก์ไปที่ `questions.export` เลย
**ทางแก้:** ย้าย route ขึ้นก่อน resource (หรือใส่ `->where('question', '[0-9]+')` ให้ resource) + เพิ่มปุ่ม export ในหน้า [questions/index](../resources/views/admin/questions/index.blade.php)

### 2.4 🟠 Filter หน้า leaderboard หลอกผู้ใช้ (Effort: S–M)
สามปัญหาซ้อนกัน:
1. Dropdown มีโหมด single/mixed/fun แต่ระบบเขียน leaderboard เฉพาะ `mode === 'ranking'` เท่านั้น ([GameService.php:220](../app/Services/GameService.php#L220)) — เลือกแล้วได้ตารางว่างเสมอ
2. ตัวเลือก "ทุกโหมด" (`value=""`) ทำให้ `$request->get('mode', 'ranking')` ได้ `''` (default ไม่ทำงานเพราะ key มีอยู่) → query `where('mode', '')` ว่างเสมอ ([GameController.php:169](../app/Http/Controllers/GameController.php#L169))
3. Flow ปกติของโหมด ranking เขียน `subject_id = NULL` (คำถามคละวิชา) → filter รายวิชาไม่มีวัน match ข้อมูลจริง

**ทางแก้:** ตัดตัวเลือกที่ไม่มีข้อมูลออกให้เหลือ ranking อย่างเดียว (หรือถ้าจะเก็บ ต้องเริ่มบันทึกโหมดอื่นลง leaderboard ด้วย — เป็นการตัดสินใจเชิง product) + normalize ค่าว่างเป็น default ฝั่ง controller

### 2.5 🟠 `quitGame` สั่งปิด session ของใครก็ได้ (Effort: S)
`GameSessionService::quit()` update ทุก session ที่ `session_id` ตรง โดยไม่เช็คว่าเป็นของ player คนที่ยิง request และไม่เช็คสถานะ ([GameSessionService.php:290-297](../app/Services/GameSessionService.php#L290)) — ใครเดา/รู้ `session_id` (UUID ที่โผล่ใน URL) ก็ flip session ที่**จบไปแล้ว**ของคนอื่นให้กลายเป็น `quit` ได้
**ทางแก้:** เพิ่มเงื่อนไข `player_id = $request->player->id` และ `status = 'active'` ก่อน update

### 2.6 🟡 สถิติ difficulty ที่ตายแล้วบนหน้า admin (Effort: S)
คอลัมน์ `difficulty` ถูก drop ไปแล้ว (migration `2025_08_29_143535`) แต่หน้า admin วิชายังนับ easy/medium/hard ซึ่งได้ 0 เสมอ — ลบ block นี้ทิ้ง หรือถ้าอยากได้ difficulty กลับมา ดู §4.6 (คำนวณจากสถิติจริงแทน)

### 2.7 🟡 "เวลาที่ใช้" บนหน้า results เป็น 00:00 เสมอ (Effort: S)
[results.blade.php:60](../resources/views/game/results.blade.php#L60) อ่าน `$session->time_used` แต่ตาราง `game_sessions` มีเฉพาะ `time_taken` (ไม่มี `time_used`) → ได้ null เสมอ, `gmdate('i:s', null)` แสดง 00:00 (และเป็น deprecation warning บน PHP 8.2)
**สาเหตุราก:** ตาราง `leaderboards` มีทั้ง `time_taken` และ `time_used` ซ้ำซ้อนกัน (คนละความหมายไม่ชัดเจน) ทำให้โค้ดแต่ละจุดหยิบใช้สลับกัน — เกี่ยวพันโดยตรงกับ tie-break ไม่ตรงกันใน §3.2 ควรตัดสินใจเหลือคอลัมน์เดียวแล้วไล่แก้ทุกจุดพร้อมกัน

---

## 3. ปรับปรุงฟังก์ชันเดิม

| # | รายการ | Priority | Effort |
|---|--------|----------|--------|
| 3.1 | Gacha draw: โหลดการ์ดครั้งเดียว + upsert ใน transaction | 🟠 | M |
| 3.2 | ตำแหน่งอันดับหน้า results: เปลี่ยน full-scan เป็น COUNT + แก้ tie-break ไม่ตรงกัน | 🟠 | S |
| 3.3 | ย้าย game state จาก PHP session ไปเก็บบน `GameSession` row | 🟠 | L |
| 3.4 | `askAudience` ใช้สถิติคำตอบจริงแทนตัวเลขปลอม | 🟡 | M |
| 3.5 | อุด cache invalidation gaps | 🟡 | S |
| 3.6 | เก็บกวาด dead code | 🟡 | S |
| 3.7 | Nickname ต้อง unique | 🟡 | S |
| 3.8 | Query portability (MySQL-only syntax) | 🟢 | S |
| 3.9 | จัดระเบียบ package.json | 🟢 | S |

### 3.1 🟠 Gacha draw ไม่มีประสิทธิภาพและไม่ atomic
`gachaDraw()` เรียก `Card::all()` ทุกครั้ง และ `gachaDrawMultiple()` วนเรียกซ้ำ — จั่ว 10 ครั้ง = โหลดการ์ด**ทั้งตาราง 10 รอบ** ([Card.php:104-137](../app/Models/Card.php#L104)) จากนั้น `drawMultiple` วน `PlayerCard::addToCollection` ทีละใบ (SELECT + INSERT/UPDATE ต่อใบ) โดยไม่มี transaction ([GachaController.php:94-113](../app/Http/Controllers/GachaController.php#L94)) — check-then-insert ไม่ atomic เสี่ยง race ชน unique constraint `(player_id, card_id)` เมื่อกดรัว
**ทางแก้:** โหลดการ์ดครั้งเดียว → สุ่ม N ใบใน memory → รวมยอดต่อการ์ด → upsert ครั้งเดียวใน `DB::transaction()` — endpoint นี้เป็น hot path ที่โดน rate limit 20/นาทีอยู่แล้ว แต่ต่อ request ก็ไม่ควรยิง ~30 query

### 3.2 🟠 ตำแหน่งอันดับบนหน้า results
`buildResultsSummary()` โหลด leaderboard **ทั้งตาราง** แล้ว linear search หา player ([GameService.php:433-448](../app/Services/GameService.php#L433)) — ใช้ COUNT 2 query แทนได้ (นับคนที่คะแนนมากกว่า + คะแนนเท่าแต่เร็วกว่า)
**บั๊กแฝงที่พบ:** จุดนี้ tie-break ด้วย `time_used` แต่การจัดอันดับจริงทุกที่ใช้ `time_taken` ([Leaderboard.php:81,91-92](../app/Models/Leaderboard.php#L81), [CacheService.php:61-62](../app/Services/CacheService.php#L61)) — คะแนนเสมอกันแล้ว "อันดับของคุณ" บนหน้า results อาจไม่ตรงกับหน้า leaderboard จริง ต้องใช้เกณฑ์เดียวกัน

### 3.3 🟠 (L) Game state ผูกกับ PHP session — เกมหายถ้า session หลุด
ลำดับคำถามที่สุ่มแล้ว + เฉลยหลัง shuffle เก็บใน PHP session ([GameSessionService.php](../app/Services/GameSessionService.php)) ขณะที่ pointer/คะแนนอยู่บน `GameSession` row แล้ว — ถ้า session หลุด (เปลี่ยนเครื่อง, cookie session หาย, ไฟล์ session ถูกลบตาม lifetime) เกมที่ค้างอยู่จะเล่นต่อไม่ได้ทั้งที่ row ยัง `active`
**ทางแก้:** เพิ่มคอลัมน์ JSON บน `game_sessions` เก็บ state ที่สุ่มแล้ว (เฉลยยังอยู่ฝั่ง server เหมือนเดิม — ไม่กระทบ anti-cheat) → ได้ฟีเจอร์ "เล่นต่อจากที่ค้าง" ฟรี และตัดข้อจำกัดเรื่อง scale ที่ DEPLOYMENT.md §6 ติดไว้ (file session ผูกเครื่องเดียว)

### 3.4 🟡 `askAudience` คือเฉลยฟรีแบบเนียนๆ
Helper "ถามผู้ชม" สร้างเปอร์เซ็นต์ปลอมที่เทให้คำตอบถูก 70–85% เสมอ ([HelperService.php:215](../app/Services/HelperService.php#L215) — และยังใช้ `rand()` อยู่ด้วย) — ในเชิงเกมเพลย์คือ helper เฉลยที่แม่นกว่า 50:50
**ทางแก้:** aggregate คำตอบจริงจาก `GameSession.answers` (JSON audit trail ที่มีอยู่แล้ว) รายคำถาม → ได้ทั้งความสมจริงและ difficulty ที่สะท้อนผู้เล่นจริง โดย fallback เป็นตัวเลข synthetic เมื่อ sample ยังน้อย (ใช้โครง aggregation เดียวกับ §4.6 ได้)

### 3.5 🟡 Cache invalidation gaps
- `QuestionController::import()` และ `update()` ไม่เรียก `CacheService::clearSubjectCache()` (ต่างจาก `store()`/`destroy()` ที่เรียก) — ย้ายคำถามข้ามวิชาแล้ว `questions_count` ค้างได้ถึง 1 ชม.
- `clearLeaderboardCache($mode, $subjectId)` กรณีส่งครบทั้งคู่ ล้างแค่ key `{mode}.{subjectId}.100` แต่ไม่ล้าง `{mode}.all.100` และ hardcode limit 100 ([CacheService.php:84-98](../app/Services/CacheService.php#L84))

### 3.6 🟡 Dead code ที่ควรลบ
- [game-legacy-helpers.js](../public/js/game-legacy-helpers.js) — header ของไฟล์เองบอกว่าไม่มีอะไรเรียกใช้ แต่**ยังถูกโหลดทุกหน้าเกม** ([layout.blade.php:86](../resources/views/game/layout.blade.php#L86))
- [game/result.blade.php](../resources/views/game/result.blade.php) (เอกพจน์) + `game-result-share.js` — unreachable, ตัวจริงคือ `results.blade.php` + `game-results-share.js`
- ไฟล์ `*.blade.php.bak` **10 ไฟล์**ที่ track อยู่ใน git (`resources/views/game/*.bak`, `player/*.bak`)
- `test_question_shuffle.php` ที่ root โปรเจค
- Dead read ของ `difficulty` ที่ drop ไปแล้ว 4 จุด: [GameSessionService.php:179](../app/Services/GameSessionService.php#L179), [GameService.php:54](../app/Services/GameService.php#L54), [question.blade.php:193](../resources/views/game/question.blade.php#L193), [game-question.js:431](../public/js/game-question.js#L431)

### 3.7 🟡 Nickname ปลอมตัวกันได้อิสระ
กติกาตอนนี้คือ `required|string|max:20|min:1` เท่านั้น ([SetupNicknameRequest.php:18](../app/Http/Requests/SetupNicknameRequest.php#L18)) — ตั้งชื่อซ้ำกับคนอื่นบน leaderboard ได้เลย
**ทางแก้:** เพิ่ม `unique:players,nickname` (case-insensitive, ignore ตัวเองตอน update) + พิจารณา min ที่สมเหตุสมผลกว่า 1 ตัวอักษร

### 3.8 🟢 Query ที่ผูกกับ MySQL
- `orderByRaw("FIELD(rarity, ...)")` ใน [CardController.php:15,48](../app/Http/Controllers/CardController.php#L15) เป็น MySQL-only — พังบน SQLite ซึ่งเป็นเหตุให้**เขียน HTTP test ของหน้า cards ไม่ได้** (ดู §5) → เปลี่ยนเป็น `CASE WHEN` หรือ sort ใน collection
- `updateRanks()` MySQL path ใช้ user variable `@rank` ที่ deprecated ([Leaderboard.php:72-84](../app/Models/Leaderboard.php#L72)) → ใช้ `ROW_NUMBER() OVER` ได้ทั้ง MySQL 8 / SQLite / PostgreSQL แล้วยุบ 2 path เหลือ path เดียว

### 3.9 🟢 package.json
`@tailwindcss/vite ^4.0.0` (ของ Tailwind 4) ปนอยู่กับ `tailwindcss ^3.1.0` (โปรเจคใช้ v3 + PostCSS) และ `alpinejs`/`@tailwindcss/forms` ซ้ำทั้งใน dependencies และ devDependencies ([package.json:9-25](../package.json#L9)) — ลบ `@tailwindcss/vite` และ dedupe

---

## 4. ฟีเจอร์ใหม่ที่ควรเพิ่ม

| # | ฟีเจอร์ | Priority | Effort |
|---|---------|----------|--------|
| 4.1 | Admin CRUD สำหรับ Cards (+ Players, Export) | 🟠 | M |
| 4.2 | Scheduler: เก็บกวาด session ค้าง + prune ข้อมูลเก่า | 🟠 | M |
| 4.3 | Gacha economy: เหรียญ → จั่ว, pity, การ์ดซ้ำ→shard | 🟡 | L |
| 4.4 | หน้าโปรไฟล์ผู้เล่น + รากฐาน achievements | 🟡 | M–L |
| 4.5 | Leaderboard: pagination, "อันดับของฉัน", บอร์ดรายช่วงเวลา | 🟡 | M |
| 4.6 | สถิติรายข้อสอบสำหรับ admin | 🟡 | M |
| 4.7 | รางวัลสะสมการ์ดครบชุด | 🟢 | M |
| 4.8 | PWA/offline — **ไม่แนะนำ** | 🟢 | — |

### 4.1 🟠 Admin CRUD สำหรับ Cards
ตอนนี้การ์ดเพิ่ม/แก้ได้ทาง `CardSeeder` เท่านั้น = **เพิ่มการ์ดใหม่ต้อง deploy โค้ด** ทั้งที่ระบบ gacha คือ content หลักของเกม — สร้าง `Admin\CardController` (resource) + upload รูป + แก้ rarity/weight โดยลอก pattern จาก [QuestionController](../app/Http/Controllers/Admin/QuestionController.php) ที่มี upload/CRUD ครบแล้ว อย่าลืมล้าง cache ที่เกี่ยวข้องหลังแก้ weight
**เฟสถัดไป:** หน้าดู/จัดการ Players (ดูสถิติ, เปลี่ยนชื่อไม่เหมาะสม), export ผู้เล่น/leaderboard เป็น Excel (maatwebsite ติดตั้งอยู่แล้ว ใช้ [QuestionsExport](../app/Exports/QuestionsExport.php) เป็นแม่แบบ)

### 4.2 🟠 Scheduler + เก็บกวาด session ค้าง
[routes/console.php](../routes/console.php) ไม่มี scheduled task เลย ผลคือ:
- Session ที่ผู้เล่นปิดแท็บทิ้ง ค้างสถานะ `active` **ตลอดกาล** — ตาราง `game_sessions` โตไม่หยุด
- ถ้า queue worker ตาย จะไม่มีอะไร sweep อันดับ leaderboard ให้ตรง

**ทางแก้:** เพิ่ม `Schedule` — (1) reap session `active` ที่เงียบเกิน ~2 ชม. → `status = 'abandoned'`, (2) `MassPrunable` ลบ session เก่าเกิน N เดือน, (3) rank sweep รายคืนกันเหนียว + เพิ่มบรรทัด cron ใน [DEPLOYMENT.md](DEPLOYMENT.md) (ตอนนี้มีแค่ queue worker ยังไม่มี cron) — ฟีเจอร์นี้เป็น**เงื่อนไขจำเป็น**ของ streaks/daily quest/บอร์ดรายช่วงเวลา (§4.4, §4.5)

### 4.3 🟡 (L) Gacha economy — เหรียญ, pity, การ์ดซ้ำ
ตอนนี้จั่วฟรีไม่จำกัด (มีแค่ rate limit) — การ์ดหมดความหมายเร็วเพราะกดรัวเดี๋ยวก็ครบ เสนอทำ 3 เฟส:
- **(a) เหรียญ:** ได้จากผลควิซ — ให้**ฝั่ง server เท่านั้น**ตอน `completeGame` (ห้ามรับค่าจาก client), จำกัดเพดานต่อวัน และให้เฉพาะโหมดที่มีการตรวจคะแนนจริงจัง กัน farm ด้วยโหมด fun → ใช้เหรียญจั่ว
- **(b) Pity system:** การันตี epic/legendary ภายใน N ครั้ง (นับ pity counter บน player, reset เมื่อออก) — conventions ระบุไว้แล้วว่า "ยังไม่มี pity"
- **(c) การ์ดซ้ำ → shard:** แลกเศษการ์ดสะสมเป็นการ์ดที่เลือกได้ ลดความเซ็งตอนคอลเลกชันใกล้ครบ

ต้องมีตาราง source/sink ของเหรียญก่อนลงมือ (game design ไม่ใช่แค่โค้ด) — แตะ `players` (+migration), [GameService.php](../app/Services/GameService.php) (จุดจ่ายเหรียญ), [Card.php](../app/Models/Card.php), [GachaController.php](../app/Http/Controllers/GachaController.php)

### 4.4 🟡 หน้าโปรไฟล์ผู้เล่น
ข้อมูลมีครบแล้วแต่ไม่มีหน้าแสดง: จำนวนเกม, ความแม่นยำ, คะแนนสูงสุด (`Player::getBestScore`), ความคืบหน้าคอลเลกชัน (`getCardCollectionStats`), อันดับปัจจุบัน — เป็นรากฐานของ achievements/badges/streak (streak ต้องรอ scheduler §4.2 สำหรับ daily reset)

### 4.5 🟡 Leaderboard ยกระดับ
- Pagination เกิน top-100 (ตอนนี้ hard cap ที่ cache key `.100`)
- ปักแถว "อันดับของฉัน" ไว้บนสุด — แทบฟรีหลังทำ §3.2 (COUNT query เดียวกัน)
- บอร์ดรายวัน/รายสัปดาห์ (query scope ตาม `created_at`; reset รายเดือนใช้ scheduler §4.2)

### 4.6 🟡 สถิติรายข้อสอบสำหรับ admin
Aggregate จาก `GameSession.answers` ที่เก็บอยู่แล้ว: อัตราตอบถูก/จำนวนครั้งที่ถูกใช้ ต่อคำถาม → admin เห็นว่าข้อไหนง่าย/ยาก/อาจเฉลยผิด — ใช้โครง aggregation เดียวกับ §3.4 และถ้าอยากได้ `difficulty` กลับมา (ที่ drop ไปเพราะกรอกมือแล้วไม่แม่น) ให้**คำนวณจาก correct-rate จริง**แทนการกรอกมือ

### 4.7 🟢 รางวัลสะสมการ์ดครบชุด
แนะนำ**คงการ์ดเป็น collection-only** — ไม่ทำ equip/bonus ที่มีผลต่อคะแนน เพราะจะทำลายความแฟร์ของ leaderboard ในบริบทควิซการศึกษา — แต่เพิ่มรางวัลเมื่อสะสมครบชุด (ผูกกับเหรียญ §4.3) + หน้า showcase แชร์ได้

### 4.8 🟢 PWA/offline — ไม่แนะนำตอนนี้
เกมเป็น server-authoritative โดยตั้งใจ (ตรวจคำตอบ/เวลา/คะแนนฝั่ง server ทั้งหมด ตาม remediation รอบก่อน) — offline play ขัดกับ anti-cheat design โดยตรง ถ้าอยากได้แค่ความเร็ว ให้ลงทุนกับ §3.1/§3.2 คุ้มกว่า

---

## 5. Testing gaps

| # | รายการ | Priority | Effort |
|---|--------|----------|--------|
| 5.1 | HTTP tests: `POST /gacha/draw/single\|multiple` (401 ไม่มี player, 404 ไม่มีการ์ด, quantity/is_new), `GET /cards/*`, `POST /game/quit` (รวม ownership หลังแก้ §2.5) | 🟡 | M |
| 5.2 | Admin CRUD behavior tests (ตอนนี้มีแค่ authorization test) — import ด้วยไฟล์ xlsx fixture จริง, update พร้อมรูป — **สอง test นี้จะจับบั๊ก §2.1/§2.2 ได้ทันที** | 🟡 | M |
| 5.3 | ⚠️ Blocker: ต้องแก้ `FIELD()` (§3.8) ก่อน ถึงจะเขียน test หน้า cards บน SQLite in-memory ได้ | — | — |

ทั้งหมดเป็น PHPUnit Feature test ตามแนวที่มีอยู่ (`tests/Concerns/PlaysGame.php` ใช้ต่อได้)

---

## 6. ลำดับการทำที่แนะนำ

| เฟส | ขอบเขต | เหตุผล |
|-----|--------|--------|
| **1** | บั๊กทั้งหมดใน §2 + quick wins §3.2, §3.5, §3.6, §3.7 | ของเสียที่ user เจอได้จริงวันนี้ งานส่วนใหญ่เป็น S |
| **2** | §4.1 (Card CRUD) + §4.2 (Scheduler) + §5 (tests) | ปลดล็อกงาน content โดยไม่ต้อง deploy + หยุดการโตของข้อมูลขยะ + กันบั๊กแบบ §2.1 เกิดซ้ำ |
| **3** | §3.1 (gacha perf) + §3.3 (state บน DB) | งานโครงสร้างที่ควรเสร็จก่อนเพิ่มระบบเศรษฐกิจ |
| **4** | §4.3–§4.6 (economy, profile, leaderboard, สถิติข้อสอบ) | ฟีเจอร์ product — ตัดสินใจ design ก่อนลงมือ |

> ⚠️ ข้อที่**ไม่**อยู่ในเอกสารนี้โดยตั้งใจ: เปิด `MustVerifyEmail` (ปิดไว้โดยเจตนา — DEPLOYMENT.md §11), ถอด legacy cookie fallback (มีกำหนดปิด ~30 วันหลัง deploy ตาม DEPLOYMENT.md §9), CAPTCHA/Turnstile และ `->uncompromised()` (ตัดสินใจไม่ใช้ external service ไว้แล้ว)
