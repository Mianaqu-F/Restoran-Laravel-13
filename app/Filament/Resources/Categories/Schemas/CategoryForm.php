<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Models\Category;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;
use App\Enums\Station;
use Filament\Forms\Components\Select;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi kategori')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama kategori')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),

                    TextInput::make('slug')
                        ->label('Alamat (slug)')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->readOnly(),
                ])
                ->columns(2),

            Section::make('Pengaturan tampilan')
                ->schema([
                    TextInput::make('sort_order')
                        ->label('Urutan tampil')
                        ->numeric()
                        ->minValue(0)
                        ->default(fn () => (Category::max('sort_order') ?? 0) + 10)
                        ->required(),

                    Select::make('station')
                        ->label('Diproses di')
                        ->options(Station::class)
                        ->default(Station::Kitchen)
                        ->required(),

                    Toggle::make('is_active')
                        ->label('Tampilkan ke pelanggan')
                        ->default(true)
                        ->inline(false),
                ])
                ->columns(2),
        ]);
    }
}
