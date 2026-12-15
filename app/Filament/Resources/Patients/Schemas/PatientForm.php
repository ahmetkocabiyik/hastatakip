<?php

namespace App\Filament\Resources\Patients\Schemas;

use App\Enums\PatientGender;
use App\Enums\PatientSource;
use App\Enums\PatientStatus;
use App\Models\District;
use App\Models\Patient;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PatientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label("Dosya No")
                    ->default(fn () => Patient::query()->latest('id')->value('number')+1)
                    ->required(),
                TextInput::make('name')
                    ->label("İsim Soyisim")
                    ->required(),
                TextInput::make('id_no')
                    ->label("TC Kimlik / Pasaport No"),
                DatePicker::make('registration_date')
                    ->default(now())
                    ->label("Kayıt Tarihi"),
                DatePicker::make('birth_date')
                    ->default(now()->subYears(20))
                    ->label("Doğum Tarihi"),
                Select::make('city_id')
                    ->label("Şehir")
                    ->default(1)
                    ->relationship('city', 'name', fn (Builder $query) => $query->orderBy('name'))
                    ->searchable()
                    ->preload()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('district_id', null)),
                Select::make('district_id')
                    ->label("İlçe")
                    ->relationship('district', 'name', fn (Builder $query, Get $get) => $query
                        ->where('city_id', $get('city_id'))
                        ->orderBy('name'))
                    ->searchable()
                    ->preload()
                    ->disabled(fn (Get $get): bool => blank($get('city_id')))
                    ->createOptionForm([
                        TextInput::make('name')
                            ->label("İlçe Adı")
                            ->required(),
                    ])
                    ->createOptionUsing(fn (array $data, Get $get): int => District::create([
                        'city_id' => $get('city_id'),
                        'name' => mb_strtoupper(str_replace(['i', 'ı'], ['İ', 'I'], $data['name']), 'UTF-8'),
                    ])->getKey()),
                Select::make('country_id')
                    ->label("Ülke")
                    ->default(1)
                    ->required()
                    ->relationship('country', 'name'),
                Textarea::make('address')
                    ->label("Adres")
                    ->rows(2)
                    ->columnSpanFull(),
                TextInput::make('phone')
                    ->label("Telefon")
                    ->tel(),
                TextInput::make('email')
                    ->label('Email Adresi')
                    ->email(),
                Select::make('sgk_id')
                    ->label("Kurum")
                    ->default(1)
                    ->relationship('sgk', 'name'),

                Select::make('source')
                    ->label("İletişim")
                    ->options(PatientSource::class)
                    ->default(PatientSource::Phone)
                    ->required(),
                ToggleButtons::make('gender')
                    ->label("Cinsiyet")
                    ->default(PatientGender::Man)
                    ->inline()
                    ->options(PatientGender::class),
                Textarea::make('allergies')
                    ->label("Alerjiler"),
                Textarea::make('drugs')
                    ->label("Kullanılan İlaçlar"),
                Textarea::make('known_illness')
                    ->label("Bilinen Hastalıklar"),
                Textarea::make('past_operations')
                    ->label("Geçmiş Cerrahiler"),
                ToggleButtons::make('smoking')
                    ->label("Sigara Kullanımı")
                    ->boolean()
                    ->inline(),
                ToggleButtons::make('alcohol')
                    ->label("Alkol Kullanımı")
                    ->boolean()
                    ->inline(),
                Textarea::make('complaint')
                    ->label("Şikayet")
                    ->columnSpanFull(),



            ]);
    }
}
