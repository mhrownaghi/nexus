<div class="grid gap-6">
    <section>
        <h3 class="text-sm font-semibold">Payload (JSON)</h3>
        <pre class="mt-2 overflow-x-auto rounded-lg bg-gray-50 p-4 text-sm dark:bg-gray-900">{{ $payload }}</pre>
    </section>

    <section>
        <h3 class="text-sm font-semibold">Error details</h3>
        <p class="mt-2 whitespace-pre-wrap text-sm">{{ $errorMessage ?: 'No error recorded.' }}</p>
    </section>
</div>
