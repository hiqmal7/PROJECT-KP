<x-modal id="confirm-modal" maxWidth="sm" title="Konfirmasi">
    <p id="confirm-modal-text" class="text-sm leading-relaxed text-ink-700"></p>

    <x-slot:footer>
        <x-button variant="outline" data-modal-close data-target="confirm-modal">Batal</x-button>
        <x-button variant="danger" id="confirm-modal-yes" data-modal-close data-target="confirm-modal">
            Ya, Lanjutkan
        </x-button>
    </x-slot:footer>
</x-modal>