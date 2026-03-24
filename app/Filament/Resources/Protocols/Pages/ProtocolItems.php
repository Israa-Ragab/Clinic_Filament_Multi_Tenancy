<?php

namespace App\Filament\Resources\Protocols\Pages;

use App\Filament\Resources\Protocols\ProtocolResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;



class ProtocolItems extends Page implements HasTable
{
    use InteractsWithTable;
    use InteractsWithRecord;

    protected static string $resource = ProtocolResource::class;

    protected string $view = 'filament.resources.protocols.pages.protocol-items';

    protected function getTableQuery()
    {
        return $this->record->items()->query();
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }
    public function table(Table $table): Table
    {
        return $table
            ->query($this->record->items()->getQuery())
            ->columns([
                TextColumn::make('medicine_name')->label('اسم الدواء'),
                TextColumn::make('dosage')->label('الجرعة'),
                TextColumn::make('frequency')->label('عدد المرات'),
                TextColumn::make('duration')->label('المدة'),
                TextColumn::make('notes')->label('ملاحظات')->wrap(),
            ])
            ->recordActions([
                // ActionGroup::make([
                //     EditAction::make()
                //         ->label('تعديل')
                //         ->icon('heroicon-o-pencil-square')
                //         ->color('info')
                //         ->slideOver(),

                //     DeleteAction::make()
                //         ->label('حذف')
                //         ->icon('heroicon-o-trash')
                //         ->requiresConfirmation()

                //         ->successNotificationTitle('تم حذف العنصر بنجاح'),
                // ])
                //     ->button()
                //     ->label('إجراءات')
                //     ->icon('heroicon-o-ellipsis-vertical')
            ])

            ->paginated(false); // بدون pagination لو حابة
    }
}
