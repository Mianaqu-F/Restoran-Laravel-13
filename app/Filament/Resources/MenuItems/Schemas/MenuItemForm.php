<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Models\MenuItem;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Support\Str;
use Filament\Schemas\Components\Utilities\Get;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi menu')
                ->schema([
                    Select::make('category_id')
                        ->label('Kategori')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),

                    TextInput::make('name')
                        ->label('Nama menu')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),

                    TextInput::make('slug')
                        ->label('Alamat')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),

                    TextInput::make('price')
                        ->label('Harga')
                        ->prefix('Rp')
                        ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
                        ->stripCharacters('.')
                        ->numeric()
                        ->minValue(0)
                        ->required(),

                    TextInput::make('promo_price')
                        ->label('Harga promo')
                        ->prefix('Rp')
                        ->helperText('Harus lebih murah dari harga normal.')
                        ->mask(RawJs::make('$money($input, \',\', \'.\', 0)'))
                        ->stripCharacters('.')
                        ->numeric()
                        ->minValue(0)
                        ->lt('price')
                        ->visible(fn (Get $get) => (bool) $get('is_promo'))
                        ->required(fn (Get $get) => (bool) $get('is_promo'))
                        ->dehydrateStateUsing(fn ($state, Get $get) => $get('is_promo') ? $state : null),

                    Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(3)
                        ->columnSpanFull(),
                ])
                ->columns(2),

                Toggle::make('track_stock')
                    ->label('Lacak stok')
                    ->helperText('Stok berkurang otomatis tiap pesanan, dan menu otomatis Habis saat stok 0.')
                    ->live(),

                TextInput::make('stock')
                    ->label('Stok awal')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->visible(fn (Get $get) => (bool) $get('track_stock'))
                    ->disabled(fn (string $operation) => $operation === 'edit')
                    ->helperText(fn (string $operation) => $operation === 'edit'
                        ? 'Ubah stok lewat tombol "Atur stok" di daftar menu supaya tercatat.'
                        : null),

                TextInput::make('low_stock_threshold')
                    ->label('Peringatan stok menipis di')
                    ->numeric()
                    ->minValue(0)
                    ->default(5)
                    ->visible(fn (Get $get) => (bool) $get('track_stock')),

            Section::make('Foto')
                ->schema([
                    FileUpload::make('image')
                        ->label('Foto menu')
                        ->helperText('Format JPG atau PNG, maksimal 2 MB.')
                        ->image()
                        ->imageEditor()
                        ->disk('public')
                        ->directory('menu')
                        ->visibility('public')
                        ->maxSize(2048),
                ]),

            Section::make('Label dan ketersediaan')
                ->schema([
                    Toggle::make('is_available')
                        ->label('Menu menyala (bisa dipesan)')
                        ->helperText('Menu yang stoknya dilacak otomatis dimatikan saat stok habis dan menyala lagi saat stok ditambah.'),
                    Toggle::make('is_best_seller')
                        ->label('Best seller'),
                    Toggle::make('is_new')
                        ->label('Menu Baru'),
                    Toggle::make('is_promo')
                        ->label('Promo')
                        ->live(),
                    TextInput::make('sort_order')
                        ->label('Urutan tampil')
                        ->helperText('Angka kecil tampil lebih dulu.')
                        ->numeric()
                        ->default(fn () => (MenuItem::max('sort_order') ?? 0) + 10)
                        ->required(),
                ])
                ->columns(3),
        ]);
    }
}
