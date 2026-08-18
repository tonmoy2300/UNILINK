# UniLink Kivabe Kaj Kore — Banglish Guide (Dhoro Tumi PHP e Kichu Jano Na)

Ei file ta lekha hoyeche emon vabe, jeno tumi jibone kokhono PHP or Laravel
er naam o shuno nai. Tumi jodi HTML/CSS ba onno kono language (Python,
Java, jai hok) shamanno o jano, tahole eta bujhte kono somossha hobe na.
Ami shuru theke shuru korbo — browser e click korle asholey pichone ki
hoy, shei theke shuru kore, UniLink er real code diye dekhabo.

Ei doc ta [HOW_I_BUILT_THIS.md](HOW_I_BUILT_THIS.md) er Banglish version
na — okhane English e detail ache. Eita tar theke shohoj bhashay, beginner
der jonno.

---

## Part 1: Web App Ashole Ki? (Basics)

Tumi jokhon browser e `unilink.com` type kore Enter chapo, tokhon ki hoy?

1. Tomar browser (Chrome/Firefox) ekta **request** pathay ekta **server**
   er kache — server mane holo ekta computer jeta 24/7 chalu thake, kothao
   internet e connected.
2. Server ta amader **code** (PHP + Laravel) chalay, dekhe je tumi ki
   chaicho (feed dekhte chao? login korte chao?).
3. Server **database** theke dorkari information ber kore (jemon: kar kar
   post ache feed e).
4. Server shob mila ekta **HTML page** banay, ar tomar browser er kache
   pathiye dey.
5. Browser shei HTML dekhay — eita tumi ja dekho screen e.

```
Tumi (Browser) ---request---> Server (PHP/Laravel code) ---query---> Database
Tumi (Browser) <---HTML page--- Server <---data--- Database
```

**PHP** hocche shei language ja diye server-side er code lekha hoy (mane,
je code ta server e chole, tumi dekho na). **Laravel** hocche PHP er upor
banano ekta **framework** — mane, onek kaj already kora ache, tomake
process ta shohoj kore deoa hoyeche. Gari banate hole tumi chaka notun
kore banao na, already-made chaka lagiye dao — Laravel oi chaka.

---

## Part 2: PHP Syntax — Ekdom Bhitor Theke

PHP file shurur hoy `<?php` diye. Tarpor shob normal code.

### Variable (ekta value rakhar jaega)

```php
$name = "Tonmoy";
$age = 21;
$isStudent = true;
```

Lokkho koro — PHP e shob variable `$` chinho diye shuru hoy. Eita PHP er
sob theke important niyom, mone rakhba.

### `echo` — kichu print/show korte

```php
echo "Hello, " . $name;   // "." diye dui ta string jog kora hoy (concatenation)
```

### `if / else` — condition check

```php
if ($age >= 18) {
    echo "Adult";
} else {
    echo "Minor";
}
```

### `foreach` — list er upor loop chalano

```php
$posts = ["Post 1", "Post 2", "Post 3"];

foreach ($posts as $post) {
    echo $post;
}
```

### Function — kaj barbar korle ekta function e likhe rakho

```php
function greet($name) {
    return "Hello, " . $name . "!";
}

echo greet("Tonmoy");   // Hello, Tonmoy!
```

### Class — real-world jinis ke code e represent kora

```php
class User {
    public $name;
    public $email;

    public function sayHi() {
        return "Hi, I'm " . $this->name;
    }
}

$user = new User();
$user->name = "Tonmoy";
echo $user->sayHi();   // Hi, I'm Tonmoy
```

`$this` mane "ei jei object ta ekhon kaj korche, tar nijer data". Ei class
concept ta khub important — Laravel er "Model" (ektu pore ashbe) asholey
ekta class e.

Eituku PHP jana thakle, ei doc er baki shob code tumi pora matro bujhte
parba. Ar kichu lagbe na.

---

## Part 3: Laravel = MVC Pattern

Laravel "**MVC**" pattern follow kore — mane **M**odel, **V**iew,
**C**ontroller. Ei tin ta jinis alada alada kaj kore:

| Naam | Ki kaj kore | Analogy |
|---|---|---|
| **Route** | URL ta dekhe bole "ei URL e gele ki hobe" | Restaurant er menu — kon dish order dile ki ashbe |
| **Controller** | Asol logic — ki korte hobe shei decide kore | Chef — order onujayi ranna kore |
| **Model** | Database er shathe kotha bole (data anay/save kore) | Store room theke ingredient anay |
| **View** | Screen e ja dekhabe, shei HTML | Plate e shajiye deoa khabar |

Ekta example diye bujhi. Dhori, tumi UniLink e `/clubs` URL e gele (mane
"Clubs" page dekhte chao).

**Step 1 — Route** (`routes/web.php`):
```php
Route::get('/clubs', [ClubController::class, 'index'])->name('clubs.index');
```
Eita bole: "`/clubs` URL e GET request (mane, shudhu dekhte chaowa,
kichu submit na kora) ashle, `ClubController` naam er class er `index`
naam er function ke call koro."

**Step 2 — Controller** (`app/Http/Controllers/ClubController.php`):
```php
public function index(Request $request): View
{
    $clubs = Club::query()
        ->orderBy('name')
        ->paginate(12);

    return view('clubs.index', ['clubs' => $clubs]);
}
```
Eita bole: "Database theke shob Club anao (naam onujayi shajiye), tarpor
`clubs.index` naam er view ke shei club gulo pathiye dao dekhanor jonno."

**Step 3 — Model** (`app/Models/Club.php`):
```php
class Club extends Model
{
    protected $fillable = ['name', 'description', 'is_public'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'club_members')
            ->wherePivot('status', 'approved');
    }
}
```
`Club::query()` — eita ashole ekta SQL query banay (jemon
`SELECT * FROM clubs ORDER BY name`), kintu tumi SQL na likhei, PHP
function call kore likhte parcho. Eike bole **Eloquent** — Laravel er
"ORM" (Object-Relational Mapping) — mane database er table ke PHP class
er moto treat kora jay.

**Step 4 — View** (`resources/views/clubs/index.blade.php`):
```blade
@foreach ($clubs as $club)
    <div class="card">
        <h3>{{ $club->name }}</h3>
        <p>{{ $club->description }}</p>
    </div>
@endforeach
```
Eita HTML, kintu `{{ }}` ar `@foreach` er moto special syntax use kore —
eike bole **Blade** (Laravel er template engine). `{{ $club->name }}` mane
"ekhane shei club er naam ta print koro".

**Total flow:** URL → Route → Controller → Model (database theke data
anlo) → View (HTML banalo) → Browser e dekha gelo.

Ei ekই flow UniLink er PROTITA feature e follow hoy — feed post, LinkUp,
blood donation, competition, shob kichu. Ekbar ei pattern bujhle, tumi
gotota codebase bujhte parba.

---

## Part 4: Database & Migration

Database e data thake **table** e — jemon Excel sheet er moto, row ar
column. UniLink e `users`, `posts`, `clubs` emon onek table ache.

Laravel e table banano hoy **Migration** file diye — eita ekta PHP file
jeta "table er structure ki hobe" shei instruction rakhe. Example
(`database/migrations/..._create_clubs_table.php`):

```php
Schema::create('clubs', function (Blueprint $table) {
    $table->id();                          // auto-increment ID column
    $table->string('name');                // text column
    $table->text('description')->nullable(); // boro text, empty rakha jay
    $table->boolean('is_public')->default(true);
    $table->timestamps();                  // created_at, updated_at auto add hoy
});
```

Eita run korle (`php artisan migrate`), Laravel nijei SQL banaiye table
create kore dey — tumi SQL likha lage na.

**Kano migration file dorkar, direct database e giye table banale hoy
na?** — Karon migration file ta GitHub e commit thake, tai je kew repo
clone korle `php artisan migrate` run kore ekই table structure pete pare.
Eita "database er structure er version control" bolte paro.

---

## Part 5: Ekta Real Feature — Puro Flow (LinkUp Approve Example)

Ekhon UniLink er ekta real, notun feature diye dekhai — jokhon LinkUp
post er owner keu response ke "approve" kore. Eita boro example, kintu
protita line explain kora ache.

**1. Route** (`routes/web.php`):
```php
Route::post('/linkup/{linkup}/responses/{response}/approve', [LinkupController::class, 'approveResponse'])
    ->name('linkup.responses.approve');
```
`{linkup}` ar `{response}` mane URL er oi part ta variable — jemon
`/linkup/5/responses/12/approve` gele, `linkup` = 5, `response` = 12.

**2. Button (View er moddhe form)** — user "Approve" button e click korle
eta submit hoy:
```blade
<form action="{{ route('linkup.responses.approve', [$linkup, $response]) }}" method="POST">
    @csrf
    <button type="submit" class="btn-green text-sm">Approve</button>
</form>
```
`@csrf` ekta hidden security token add kore — eita na thakle, onno kono
website theke form submit kore tomar account e kaj kora jete parto
(hacker der attack thamano hoy).

**3. Controller** (`app/Http/Controllers/LinkupController.php`):
```php
public function approveResponse(Request $request, LinkupRequest $linkup, LinkupResponse $response): RedirectResponse
{
    $this->authorize('update', $linkup);           // check: ei user ki eita korar right rakhe?

    abort_unless($response->linkup_request_id === $linkup->id, 404);  // safety check

    $response->update(['status' => 'approved']);    // database e update
    $response->user->notify(new LinkupResponseDecided($response));   // notification pathao

    return redirect()->route('linkup.show', $linkup);  // wapos LinkUp page e pathay dao
}
```

Line by line:
- `$this->authorize('update', $linkup)` — eita check kore je "ei user ki
  asholey ei LinkUp post er owner?" Jodi na hoy, automatic error dekhay
  (403 Forbidden). Eita likha ache `LinkupRequestPolicy.php` file e —
  Laravel er "**Policy**" system, ekta jaigay authorization rule rakha jay.
- `$response->update([...])` — eita database e giye shudhu shei ekta row
  er `status` column update kore.
- `notify(...)` — user ke ekta notification pathay ("tomar response
  approve hoyeche"), eita "Notifications" bell icon e dekha jabe.
- `redirect()->route(...)` — kaj shesh hole, user ke abar LinkUp page e
  pathiye dey (browser refresh hoye jay, notun data dekhay).

**4. Model** (`app/Models/LinkupResponse.php`) — eikhane bola ache
messaging kokhon allow hobe:
```php
public function canMessage(User $user): bool
{
    return $this->status === 'approved' && $this->isVisibleTo($user);
}
```
Mane: "Message korte parbe shudhu jodi status 'approved' hoy, ar shei
user ta ei conversation er shathe jorito hoy (owner ba responder)."

**5. View update** — approve howar por, page e ekhon private message box
dekha jabe:
```blade
@if ($response->canMessage(auth()->user()))
    <x-private-thread :messages="$response->messages" :action="route('linkup.responses.reply', $response)" />
@endif
```
`auth()->user()` mane "ekhon je user login kore ache, tar info".
`@if` — jodi `canMessage()` true return kore, tobei ei message box ta
dekhabe, na hole dekhabe na.

**Eituku hocche EKTA feature er puro flow.** Baki shob feature (post
like, club join, blood donation, competition) — shobই ei ekই pattern:
Route → Button/Form → Controller function → Model update → View te
result dekhano.

---

## Part 6: Onno Important Concept Gulo (Cheat Sheet)

| Term | Ki eita, Banglish e |
|---|---|
| **Route** | URL ke code er shathe joraner map. `routes/web.php` file e shob route lekha ache. |
| **Controller** | Asol kaj kore emon function gulo rakhe. Ekta feature (jemon Clubs) er shob controller function ekই file e (`ClubController.php`). |
| **Model** | Ekta database table ke represent kore. `User` model = `users` table. |
| **Migration** | Database table banano/change korar instruction file. |
| **View / Blade** | HTML + `{{ }}`, `@if`, `@foreach` diye lekha template. Screen e ja dekhay. |
| **Eloquent** | Laravel er system, jeta diye SQL na likhei database er shathe kaj kora jay (`Club::where(...)->get()` emon). |
| **Middleware** | Request ta controller e pouchanor AGE ekta check chalay — jemon "ei user ki login kora ache?" (`auth` middleware) ba "ei user ki admin?" (`admin` middleware). |
| **Policy** | "Ei user ki EI NIRDISTO jinish ta korte pare?" emon rule rakhe (jemon: "ei club ta ki ei user delete korte parbe?"). |
| **Migration vs Seeder** | Migration = table banay (kaathamo). Seeder = table e demo/test data bhore dey. |
| **`$fillable`** | Model e bola thake, kon kon field form theke sorasori shubidhajonok vabe fill kora jabe (security er jonno — sensitive field jemon `is_admin` eikhane rakha hoy na, jate keu form diye nijeke admin banate na pare). |
| **Notification** | Laravel er built-in system, user ke "kichu ekta hoyeche" bole janano jay — database e save hoy, bell icon e dekha jay. |
| **Route Model Binding** | `{linkup}` URL e likhle, Laravel nijei database theke shei ID diye `LinkupRequest` model ta khuje ene controller er function e diye dey — tomake manually query korte hoy na. |
| **Session** | User login thakle, kon user ta shei info browser er ekta cookie + server er ekta storage e mone rakha hoy — pratita page e abar login korte hoy na. |
| **Migration file naam er number** (jemon `2026_08_19_000001_...`) | Eita date/time — Laravel eituku diye bujhe kon migration age run hobe, kon ta pore. |

---

## Part 7: Notun Feature Add Korte Hole (Recipe)

Jodi tumi UniLink e notun kichu add korte chao, ei order e korte hobe:

1. **Migration** — jodi notun kono data save korte hoy, prothome table
   banao (ba existing table e column add koro).
   ```
   php artisan make:migration add_something_to_posts_table
   ```
2. **Model** — jodi notun table, notun Model class banao. Relation gulo
   (`hasMany`, `belongsTo`, ityadi) likho.
3. **Route** — `routes/web.php` e notun URL add koro.
4. **Controller function** — asol logic likho (validate koro, database e
   save koro, redirect koro).
5. **View** — Blade file e HTML likho, form/button add koro.
6. **Test** (thakle valo) — `tests/Feature/` e ekta test file banao,
   check koro je feature ta thik moto kaj kore.

Ei order ta UniLink er protita existing feature e follow kora hoyeche —
tumi jekono controller khule dekhle ekই pattern peye jabe.

---

## Part 8: Kothay Ki Khuje Pabe (Folder Tour)

```
laravel-app/
├── routes/web.php              ← shob URL এখানে lekha
├── app/
│   ├── Http/Controllers/       ← protita feature er controller file
│   ├── Models/                 ← protita database table er model
│   ├── Policies/               ← "ke ki korte pare" rule
│   └── Notifications/          ← notification message gulo
├── database/
│   └── migrations/             ← table banano/change korar file
├── resources/
│   ├── views/                  ← Blade template (HTML)
│   └── css/app.css             ← design/style
└── tests/Feature/              ← automatic test file
```

Kono confusion hole, `routes/web.php` diye shuru koro — okhane URL
dekhle bujhbe kon Controller function ta call hoy, tarpor shei
Controller file khule dekho, tarpor dorkar hole Model ba View dekho.

---

## Shesh Kotha

PHP/Laravel prothom dekhle onek boro/complex mone hote pare, kintu asholey
eita mattro ekই pattern (Route → Controller → Model → View) barbar repeat
hocche, protita feature e. Ekbar ei flow ta bhalo moto bujhe gele, tumi
UniLink er je kono file khulei bujhte parba shekhane ki hocche — ei doc ta
tomar shathe rekhe dio, dorkar hole abar dekho.
