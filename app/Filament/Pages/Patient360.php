<?php

namespace App\Filament\Pages;

use App\Models\Patient;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\Form;

class Patient360 extends Page
{
    protected string $view = 'filament.pages.patient360';
    protected static bool $shouldRegisterNavigation = false;

    public function form(Form $form): Form
{
    return $form->schema([
        Select::make('patient_id')
            ->label('Select Patient')
            ->searchable()
            ->getSearchResultsUsing(fn (string $search) => Patient::where('name', 'like', "%{$search}%")->orWhere('code', $search)->limit(10)->pluck('name', 'id'))
            ->live()
            ->required(),
    ]);
}
}
