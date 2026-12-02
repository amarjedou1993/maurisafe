@extends('errors.layout')

@section('title', __('Too many requests'))
@section('code', '429')
@section('heading', __('Too many requests'))
@section('message', __('Please wait a minute before sending the form again, or call us directly.'))
