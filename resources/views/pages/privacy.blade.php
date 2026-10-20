@extends('layouts.app')
@section('title', 'Privacy Policy – Douyin Downloader')
@section('content')
<div class="container-narrow section">
    <h1>Privacy Policy</h1>
    <p>Last updated: {{ date('F j, Y') }}</p>
    
    <h3>1. Information We Collect</h3>
    <p>We do not require you to create an account. We do not collect names, email addresses, or passwords. We do not track your IP address permanently; any IP-based rate limiting uses cryptographic hashing to protect your identity.</p>
    
    <h3>2. Cookies and Sessions</h3>
    <p>We use basic session cookies strictly necessary for the website to function (e.g., protecting against CSRF attacks). We do not use tracking or advertising cookies.</p>
    
    <h3>3. Third-Party Links</h3>
    <p>Our service interacts with Douyin's servers to resolve videos. Their privacy policies apply to any data they collect when you view their content.</p>
    
    <h3>4. Logs</h3>
    <p>We log anonymous analytics (such as request counts and error codes) to keep the service running. We do not log raw IP addresses or personal information.</p>
</div>
@endsection