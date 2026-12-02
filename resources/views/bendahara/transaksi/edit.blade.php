
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            Edit Transaksi
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 rounded-lg shadow">

                <form action="{{ route('bendahara.transaksi.update', $transaksi->id) }}"
                      method="POST">
                    @csrf
                    @method('PUT')

                    @include('bendahara.transaksi._form')

                    <div class="flex gap-3 mt-6">
                        <button type="submit"
                                class="bg-blue-600 text-white px-5 py-2 rounded">
                            Simpan Perubahan
                        </button>

                        <a href="{{ route('bendahara.transaksi.index') }}"
                           class="bg-gray-500 text-white px-5 py-2 rounded">
                            Kembali
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>
