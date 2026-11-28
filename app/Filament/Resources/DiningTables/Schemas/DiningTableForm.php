<?php

namespace App\Filament\Resources\DiningTables\Schemas;

use App\Enums\TableLocation;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class DiningTableForm
{

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi meja')
                ->schema([
                    TextInput::make('number')
                        ->label('Nomor meja')
                        ->placeholder('Contoh: 1 atau A1')
                        ->required()
                        ->maxLength(20)
                        ->unique(ignoreRecord: true),

                    TextInput::make('capacity')
                        ->label('Kapasitas (kursi)')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(50)
                        ->default(4)
                        ->required(),

                    Select::make('location')
                        ->label('Lokasi meja')
                        ->options(TableLocation::class)
                        ->default('indoor')
                        ->required()
                        ->native(false),

                    Toggle::make('is_active')
                        ->label('Meja aktif')
                        ->helperText('Matikan jika meja sedang tidak dipakai (rusak, disimpan, dan sebagainya).')
                        ->default(true)
                        ->inline(false),
                ])
                ->columns(2),

            Section::make('Kode QR')
                ->schema([
                    TextInput::make('qr_token')
                        ->label('Token QR')
                        ->disabled()
                        ->dehydrated(false),
                ])
                ->visibleOn('edit'),
        ]);
    }
}
