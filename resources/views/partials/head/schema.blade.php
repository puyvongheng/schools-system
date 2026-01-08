@php
$schema = [
  '@context' => 'https://schema.org',
  '@type' => 'Organization',
  'name' => config('app.name'),
  'url' => url()->current(),
  'description' => $description ?? 'Default description',
];
@endphp

<script type="application/ld+json">
{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
</script>
