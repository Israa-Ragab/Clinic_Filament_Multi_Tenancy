<x-filament-panels::page>
    <form wire:submit.prevent="save">
        {{ $this->form }}

        <div class="mt-6">
            <x-filament::button type="submit" class="m-2" size="lg" color="success">
                حفظ بيانات الكشف والروشتة
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>