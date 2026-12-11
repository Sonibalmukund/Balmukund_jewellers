@extends('layouts.app', ['pageTitle'=>'Add Item','breadcrumbs'=>['Dashboard'=>route('admin.dashboard'),'Item Master'=>route('admin.items.index'),'Add Item'=>null]])
@section('content')
<x-ui.page-heading title="Add catalogue item" kicker="Item master" subtitle="Create a reusable jewellery item that can be selected while billing." />
@include('admin.catalog-items._form')
@endsection
