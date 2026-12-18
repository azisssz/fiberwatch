@props([
    'sidebar' => false,
])

@if ($sidebar)
    <flux:sidebar.brand name="FiberWatch" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-10 items-center justify-center rounded-[10px] bg-fw-aksen text-[15px] font-extrabold text-fw-aksen-gelap">
            FW
        </x-slot>
    </flux:sidebar.brand>
@else
    <flux:brand name="FiberWatch" {{ $attributes }}>
        <x-slot name="logo" class="flex aspect-square size-10 items-center justify-center rounded-[10px] bg-fw-aksen text-[15px] font-extrabold text-fw-aksen-gelap">
            FW
        </x-slot>
    </flux:brand>
@endif
