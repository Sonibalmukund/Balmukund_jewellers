@extends('layouts.app', ['pageTitle'=>'Edit '.$item->display_name,'breadcrumbs'=>['Dashboard'=>route('admin.dashboard'),'Item Master'=>route('admin.items.index'),$item->display_name=>null]])
@section('content')
<x-ui.page-heading :title="$item->display_name" kicker="Edit catalogue item" :subtitle="$item->sku.' · '.ucfirst($item->metal_type).' · '.$item->default_purity" />
@include('admin.catalog-items._form')
@endsection
