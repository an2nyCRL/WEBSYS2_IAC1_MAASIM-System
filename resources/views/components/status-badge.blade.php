@props(['status' => 'draft'])
@php
$value = $status instanceof \BackedEnum ? $status->value : (string) $status;
$labels = ['approved'=>'Approved','pending'=>'Awaiting approval','draft'=>'Draft','rejected'=>'Changes requested','expired'=>'Expired','archived'=>'Archived','active'=>'Active','inactive'=>'Inactive'];
@endphp
<span {{ $attributes->merge(['class' => 'badge badge-'.$value]) }}><span class="badge-dot"></span>{{ $labels[$value] ?? ucfirst(str_replace('_', ' ', $value)) }}</span>
