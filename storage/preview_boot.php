<?php
$u = App\Models\User::firstOrCreate(
    ['email' => 'preview@example.com'],
    ['name' => 'ضيف المعرض', 'password' => 'preview123']
);
echo 'ok '.$u->id.PHP_EOL;
echo App\Models\Product::with('category')->get()->map(fn($p)=>[$p->name,$p->price,$p->category?->name,$p->imageUrl()])->toJson(JSON_UNESCAPED_UNICODE).PHP_EOL;
