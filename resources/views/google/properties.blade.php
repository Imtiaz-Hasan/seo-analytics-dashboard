<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200">Add Search Console properties</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow sm:rounded-lg p-6">
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Connected as <strong>{{ $account->email }}</strong>. Select the properties to track.
                </p>

                <form method="POST" action="{{ route('google.properties.store') }}" class="space-y-3">
                    @csrf
                    @forelse ($properties as $property)
                        @php($already = in_array($property['url'], $existing, true))
                        <label class="flex items-center gap-3 p-3 rounded-md border border-gray-200 dark:border-gray-700 {{ $already ? 'opacity-50' : '' }}">
                            <input type="checkbox" name="properties[]" value="{{ $property['url'] }}"
                                   @disabled($already)
                                   class="rounded border-gray-300 dark:border-gray-600 text-indigo-600">
                            <span class="text-sm text-gray-800 dark:text-gray-200">{{ $property['url'] }}</span>
                            @if ($already)<span class="text-xs text-gray-400">already added</span>@endif
                        </label>
                    @empty
                        <p class="text-sm text-gray-500 dark:text-gray-400">No Search Console properties found for this account.</p>
                    @endforelse

                    <x-input-error :messages="$errors->get('properties')" class="mt-2" />

                    <div class="flex justify-end pt-2">
                        <x-primary-button>Add selected &amp; sync</x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
