
<x-app-layout>
    @php
        $halamanKembali = route('bendahara.transaksi.index');
        if (request()->filled('tabungan_id')) {
            $halamanKembali = route('bendahara.tabungan', ['program_id' => request('tabungan_id')]);
        } elseif (request('sumber') === 'tabungan_field_trip') {
            $halamanKembali = route('bendahara.tabungan');
        }
    @endphp
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Tambah Transaksi
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="card form-card">

                <form action="{{ route('bendahara.transaksi.store') }}" method="POST">
                    @csrf

                    @include('bendahara.transaksi._form')

                    <div class="flex gap-3 mt-6">
                        <button type="submit" class="button button-primary">
                            Simpan Transaksi
                        </button>

                        <a href="{{ $halamanKembali }}"
                           class="button button-light">
                            Kembali
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
