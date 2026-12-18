<flux:dropdown position="top" align="start" class="w-full">
    <button type="button" data-test="sidebar-menu-button"
        class="flex w-full cursor-pointer items-center gap-2.5 rounded-full border border-fw-garis bg-fw-panel py-2 pr-3.5 pl-1.5 text-start hover:bg-fw-hover">
        <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-fw-aksen text-sm font-extrabold text-fw-aksen-gelap">
            {{ auth()->user()->initials() }}
        </span>
        <span class="grid min-w-0 flex-1 leading-tight">
            <span class="truncate text-[13px] font-semibold text-fw-teks">{{ auth()->user()->name }}</span>
            <span class="truncate text-xs text-fw-redup">{{ auth()->user()->role->label() }}</span>
        </span>
        <flux:icon.chevron-up class="size-4 shrink-0 text-fw-redup" />
    </button>

    <flux:menu class="w-52! max-w-52! rounded-2xl border border-fw-garis bg-fw-panel p-4">
        <div class="flex items-center gap-3 border-b border-fw-garis pb-3.5">
            <span class="flex size-9.5 shrink-0 items-center justify-center rounded-xl bg-fw-aksen text-sm font-extrabold text-fw-aksen-gelap">
                {{ auth()->user()->initials() }}
            </span>
            <div class="grid min-w-0 flex-1 leading-tight">
                <span class="truncate text-sm font-semibold text-fw-teks">{{ auth()->user()->name }}</span>
                <span class="truncate text-xs text-fw-redup">{{ auth()->user()->email }}</span>
            </div>
        </div>
        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate class="mt-2 font-semibold">
            {{ __('Pengaturan') }}
        </flux:menu.item>
        <form method="POST" action="{{ route('logout') }}" class="w-full">
            @csrf
            <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                class="w-full cursor-pointer font-semibold" data-test="logout-button">
                {{ __('Keluar') }}
            </flux:menu.item>
        </form>
    </flux:menu>
</flux:dropdown>
