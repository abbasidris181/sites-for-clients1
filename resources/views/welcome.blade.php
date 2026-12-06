<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - Secure Identity Verification Solutions</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/logo-mini.svg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/theme.css') }}">
    <style>
        .site-landing {
            --primary: var(--site-blue-deep);
            --primary-dark: var(--site-navy);
            --secondary: var(--site-blue);
            --accent: var(--site-navy-soft);
            --light: var(--site-blue-tint);
            --lighter: var(--site-surface);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f8fafc 0%, #e0f2fe 100%);
            color: #1e293b;
            min-height: 100vh;
        }

        .brand-bg {
            background-color: var(--primary);
        }

        .brand-bg-dark {
            background-color: var(--primary-dark);
        }

        .brand-gradient {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }

        .brand-text {
            color: var(--primary);
        }

        .brand-text-gradient {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 4px 6px rgba(15, 23, 42, 0.2);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(15, 23, 42, 0.3);
            background: linear-gradient(135deg, var(--primary-dark) 0%, var(--accent) 100%);
        }

        .btn-secondary {
            border: 2px solid var(--primary);
            color: var(--primary);
            transition: all 0.3s ease;
        }

        .btn-secondary:hover {
            background-color: var(--primary);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(15, 23, 42, 0.25);
        }

        .service-card {
            transition: all 0.3s ease;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
        }

        .service-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 20px rgba(15, 23, 42, 0.15);
            background: white;
        }

        .service-card:hover .service-icon {
            transform: scale(1.1);
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        }

        .service-icon {
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 18px;
            background: var(--lighter);
            transition: all 0.3s ease;
        }

        .animate-bounce-slow {
            animation: bounce 3s infinite;
        }

        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }

        .nav-link {
            position: relative;
            padding-bottom: 5px;
        }

        .nav-link:after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 0;
            background: var(--primary);
            transition: width 0.3s ease;
        }

        .nav-link:hover:after {
            width: 100%;
        }

        .nav-link.active:after {
            width: 100%;
        }

        .contact-input {
            border: 1px solid #d1d5db;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.7);
        }

        .contact-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(15, 23, 42, 0.15);
            background: white;
        }

        .floating {
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }

        .fade-in {
            animation: fadeIn 1s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 16px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.15);
        }

        /* New blobs with updated color */
        @keyframes blob-anim {
            0%, 100% { transform: translate(0px, 0px) scale(1); }
            33% { transform: translate(30px, -50px) scale(1.1); }
            66% { transform: translate(-20px, 20px) scale(0.9); }
        }

        .blob {
            position: absolute;
            border-radius: 50%;
            filter: blur(40px);
            opacity: 0.14;
            z-index: 0;
            animation: blob-anim 12s infinite ease-in-out;
        }

        .blob-1 {
            width: 300px;
            height: 300px;
            background: #0369a1;
            top: 10%;
            left: 5%;
            animation-duration: 15s;
        }

        .blob-2 {
            width: 400px;
            height: 400px;
            background: #0284c7;
            bottom: 10%;
            right: 5%;
            animation-duration: 18s;
        }
    </style>
</head>
<body class="site-landing antialiased">
    @php($logoUrl = $settings?->logoUrl())
    <!-- Animated blobs in background -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <!-- Loader -->
    <div id="loader-wrapper" class="fixed inset-0 bg-white z-50 flex items-center justify-center transition-opacity duration-500">
        <div class="loader border-4 border-t-4 border-t-[#0369a1] border-gray-200 rounded-full w-16 h-16 animate-spin"></div>
    </div>

    <!-- Navigation -->
    <nav class="bg-white/90 backdrop-blur-md shadow-sm sticky top-0 z-50" x-data="{ open: false, scrolled: false }"
        @scroll.window="scrolled = (window.pageYOffset > 10)">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-20 items-center">
                <!-- Logo + Brand -->
                <div class="flex items-center space-x-3">
                    @if ($logoUrl)
                        <img class="site-brand-image" src="{{ $logoUrl }}" alt="">
                    @else
                        <div class="bg-[#e0f2fe] w-12 h-12 rounded-xl flex items-center justify-center">
                            <i class="fas fa-fingerprint text-2xl brand-text-gradient"></i>
                        </div>
                    @endif
                    <span class="text-2xl font-bold text-slate-800">{{ config('app.name') }}</span>
                </div>

                <!-- Desktop Nav -->
                <div class="hidden md:flex space-x-10">
                    <a href="#" class="nav-link text-slate-800 font-medium active">Home</a>
                    <a href="#services" class="nav-link text-slate-600 hover:text-slate-900 font-medium">Services</a>
                    <a href="#stats" class="nav-link text-slate-600 hover:text-slate-900 font-medium">Why Us</a>
                    <a href="#contact" class="nav-link text-slate-600 hover:text-slate-900 font-medium">Contact</a>
                </div>

                <!-- Auth Buttons -->
                <div class="hidden md:flex items-center space-x-4">
                    <a href="{{ route('auth.login') }}" class="btn-secondary px-6 py-2 rounded-lg font-medium">Login</a>
                    <a href="{{ route('auth.register') }}" class="btn-primary px-6 py-2 rounded-lg font-medium">Register</a>
                </div>

                <!-- Mobile Menu Button -->
                <div class="md:hidden flex items-center">
                    <button @click="open = !open" type="button" class="landing-menu-toggle" aria-label="Toggle navigation" :aria-expanded="open.toString()">
                        <svg x-show="!open" xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg x-show="open" xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display: none;">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="md:hidden" x-show="open" x-transition>
            <div class="px-4 pt-2 pb-5 space-y-3">
                <a href="#" class="block px-4 py-3 rounded-lg bg-[#e0f2fe] text-[#0369a1] font-medium">Home</a>
                <a href="#services" class="block px-4 py-3 rounded-lg hover:bg-[#e0f2fe] text-gray-700 font-medium">Services</a>
                <a href="#stats" class="block px-4 py-3 rounded-lg hover:bg-[#e0f2fe] text-gray-700 font-medium">Why Us</a>
                <a href="#contact" class="block px-4 py-3 rounded-lg hover:bg-[#e0f2fe] text-gray-700 font-medium">Contact</a>
                <div class="pt-2 flex space-x-3">
                    <a href="{{ route('auth.login') }}" class="flex-1 btn-secondary text-center py-3 rounded-lg font-medium">Login</a>
                    <a href="{{ route('auth.register') }}" class="flex-1 btn-primary text-center py-3 rounded-lg font-medium">Register</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="pt-10 pb-16 md:pt-16 md:pb-24 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid md:grid-cols-2 gap-12 items-center">
                <div class="text-center md:text-left fade-in">
                    <h1 class="text-4xl md:text-5xl lg:text-6xl font-bold leading-tight">
                        Secure Identity Verification with <span class="brand-text-gradient">{{ config('app.name') }}</span>
                    </h1>
                    <p class="mt-6 text-xl text-slate-600 max-w-2xl">
                        Professional verification and agency services. Fast, reliable, and secure solutions for all your identity verification needs.
                    </p>
                    <div class="mt-10 flex flex-col sm:flex-row gap-4 justify-center md:justify-start">
                        <a href="{{ route('auth.login') }}" class="btn-primary px-8 py-4 rounded-xl font-medium text-lg">
                            Get Started <i class="ml-2 fas fa-arrow-right"></i>
                        </a>
                        <a href="#services" class="btn-secondary px-8 py-4 rounded-xl font-medium text-lg">
                            Explore Services
                        </a>
                    </div>

                    <div class="mt-12 flex flex-wrap justify-center md:justify-start gap-6">
                        <div class="flex items-center">
                            <div class="flex -space-x-2">
                                <img src="https://randomuser.me/api/portraits/women/12.jpg" alt="User" class="w-10 h-10 rounded-full border-2 border-white">
                                <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="User" class="w-10 h-10 rounded-full border-2 border-white">
                                <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="User" class="w-10 h-10 rounded-full border-2 border-white">
                            </div>
                            <div class="ml-4">
                                <p class="text-slate-800 font-medium">5,000+ Agents</p>
                                <p class="text-slate-600 text-sm">Trusted by professionals</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="relative flex justify-center fade-in">
                    <div class="relative">
                        <div class="relative bg-white rounded-3xl shadow-xl overflow-hidden border-8 border-white w-full max-w-md">
                            <div class="brand-gradient h-48 flex items-center justify-center">
                                <i class="fas fa-id-card text-white text-6xl"></i>
                            </div>
                            <div class="p-6">
                                <h3 class="text-xl font-bold text-slate-800">Identity Verification</h3>
                                <p class="mt-2 text-slate-600">Secure and reliable verification services for all your needs</p>
                                <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3">
                                    <div class="flex items-center text-[#0369a1]">
                                        <i class="fas fa-shield-alt text-xl"></i>
                                        <span class="ml-2 font-medium">Bank-level Security</span>
                                    </div>
                                    <div class="flex items-center text-[#0369a1]">
                                        <i class="fas fa-bolt text-xl"></i>
                                        <span class="ml-2 font-medium">Instant Results</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section id="stats" class="py-16 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h2 class="text-base font-semibold tracking-wide brand-text uppercase">Why Choose Us</h2>
                <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                    Trusted by Thousands of Professionals
                </p>
            </div>

            <div class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="stat-card p-8 flex flex-col items-center text-center">
                    <div class="service-icon">
                        <i class="fas fa-bolt text-2xl brand-text-gradient"></i>
                    </div>
                    <h3 class="mt-6 text-4xl font-bold text-slate-900">98%</h3>
                    <p class="mt-2 text-slate-600">Verification Success Rate</p>
                    <p class="mt-4 text-slate-500">Highest industry success rate with instant results</p>
                </div>

                <div class="stat-card p-8 flex flex-col items-center text-center">
                    <div class="service-icon">
                        <i class="fas fa-shield-alt text-2xl brand-text-gradient"></i>
                    </div>
                    <h3 class="mt-6 text-4xl font-bold text-slate-900">100%</h3>
                    <p class="mt-2 text-slate-600">Secure & Encrypted</p>
                    <p class="mt-4 text-slate-500">Military-grade encryption for all your sensitive data</p>
                </div>

                <div class="stat-card p-8 flex flex-col items-center text-center">
                    <div class="service-icon">
                        <i class="fas fa-headset text-2xl brand-text-gradient"></i>
                    </div>
                    <h3 class="mt-6 text-4xl font-bold text-slate-900">24/7</h3>
                    <p class="mt-2 text-slate-600">Customer Support</p>
                    <p class="mt-4 text-slate-500">Dedicated support team ready to assist you anytime</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services" class="py-16 md:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <h2 class="text-base font-semibold tracking-wide brand-text uppercase">Our Solutions</h2>
                <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                    Comprehensive Verification Services
                </p>
                <p class="mt-4 max-w-2xl mx-auto text-xl text-slate-600">
                    All the tools you need for identity verification and business registration
                </p>
            </div>

            <div class="mt-16 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <!-- NIN Service -->
                <div class="service-card">
                    <div class="p-8">
                        <div class="service-icon">
                            <i class="fas fa-id-card text-2xl text-[#0369a1]"></i>
                        </div>
                        <h3 class="mt-6 text-2xl font-bold text-slate-900">NIN Verification</h3>
                        <p class="mt-4 text-slate-600">Instant National Identity Number verification with multiple lookup options and secure document handling.</p>
                        <div class="mt-8">
                            <a href="#" class="inline-flex items-center brand-text font-medium">
                                Learn more <i class="ml-2 fas fa-arrow-right text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- BVN Service -->
                <div class="service-card">
                    <div class="p-8">
                        <div class="service-icon">
                            <i class="fas fa-university text-2xl text-[#0369a1]"></i>
                        </div>
                        <h3 class="mt-6 text-2xl font-bold text-slate-900">BVN Services</h3>
                        <p class="mt-4 text-slate-600">Bank Verification Number validation, document generation, and secure financial identity verification.</p>
                        <div class="mt-8">
                            <a href="#" class="inline-flex items-center brand-text font-medium">
                                Learn more <i class="ml-2 fas fa-arrow-right text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Enrollment Service -->
                <div class="service-card">
                    <div class="p-8">
                        <div class="service-icon">
                            <i class="fas fa-user-plus text-2xl text-[#0369a1]"></i>
                        </div>
                        <h3 class="mt-6 text-2xl font-bold text-slate-900">BVN Enrollment</h3>
                        <p class="mt-4 text-slate-600">Become a BVN enrollment agent, enroll customers, and earn commissions with our comprehensive platform.</p>
                        <div class="mt-8">
                            <a href="#" class="inline-flex items-center brand-text font-medium">
                                Learn more <i class="ml-2 fas fa-arrow-right text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Business Registration -->
                <div class="service-card">
                    <div class="p-8">
                        <div class="service-icon">
                            <i class="fas fa-building text-2xl text-[#0369a1]"></i>
                        </div>
                        <h3 class="mt-6 text-2xl font-bold text-slate-900">Business Registration</h3>
                        <p class="mt-4 text-slate-600">Register and upgrade your business with CAC registration services and official documentation support.</p>
                        <div class="mt-8">
                            <a href="#" class="inline-flex items-center brand-text font-medium">
                                Learn more <i class="ml-2 fas fa-arrow-right text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-16 md:py-24 brand-gradient">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white rounded-3xl shadow-xl p-8 md:p-12">
                <div class="grid md:grid-cols-2 gap-12 items-center">
                    <div>
                        <h2 class="text-3xl md:text-4xl font-bold text-slate-900">
                            Ready to get started with <span class="brand-text-gradient">{{ config('app.name') }}</span>?
                        </h2>
                        <p class="mt-4 text-xl text-slate-600 max-w-xl">
                            Join thousands of professionals who trust our secure verification services for their identity verification needs.
                        </p>
                        <div class="mt-8 flex flex-wrap gap-4">
                            <a href="{{ route('auth.register') }}" class="btn-primary px-8 py-4 rounded-xl font-medium text-lg">
                                Create Account
                            </a>
                            <a href="#contact" class="btn-secondary px-8 py-4 rounded-xl font-medium text-lg">
                                Contact Sales
                            </a>
                        </div>
                    </div>
                    <div class="flex justify-center">
                        <div class="relative">
                            <div class="absolute -top-6 -left-6 w-32 h-32 bg-[#7dd3fc] rounded-full opacity-30"></div>
                            <div class="absolute -bottom-6 -right-6 w-32 h-32 bg-[#0284c7] rounded-full opacity-30"></div>
                            <div class="relative bg-[#e0f2fe] rounded-2xl p-6 w-full max-w-sm">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <h4 class="font-bold text-slate-800">Starter Plan</h4>
                                        <p class="text-slate-600">Perfect for individuals</p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-2xl font-bold brand-text">₦5,000<span class="text-sm font-normal">/month</span></p>
                                    </div>
                                </div>
                                <ul class="mt-6 space-y-3">
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                        <span>Up to 50 verifications</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                        <span>Basic document support</span>
                                    </li>
                                    <li class="flex items-center">
                                        <i class="fas fa-check-circle text-green-500 mr-2"></i>
                                        <span>Email support</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact" class="py-16 md:py-24 bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-16">
                <div>
                    <div class="text-center lg:text-left">
                        <h2 class="text-base font-semibold tracking-wide brand-text uppercase">Get in touch</h2>
                        <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 sm:text-4xl">
                            Contact our team
                        </p>
                        <p class="mt-4 text-xl text-slate-600 max-w-xl">
                            Have questions or need support? Our team is here to help you.
                        </p>
                    </div>

                    <div class="mt-12 space-y-8">
                        @if (config('mail.support_address'))
                            <div class="flex items-start">
                                <div class="flex-shrink-0 bg-[#e0f2fe] rounded-lg p-3">
                                    <i class="fas fa-envelope text-xl brand-text"></i>
                                </div>
                                <div class="ml-4">
                                    <h3 class="text-lg font-semibold text-slate-900">Email us</h3>
                                    <p class="mt-1 text-slate-600">Get answers to your questions</p>
                                    <a href="mailto:{{ config('mail.support_address') }}" class="mt-2 inline-block brand-text font-medium">{{ config('mail.support_address') }}</a>
                                </div>
                            </div>
                        @endif

                        <div class="flex items-start">
                            <div class="flex-shrink-0 bg-[#e0f2fe] rounded-lg p-3">
                                <i class="fas fa-phone-alt text-xl brand-text"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-slate-900">Call us</h3>
                                <p class="mt-1 text-slate-600">Mon-Fri from 8am to 5pm</p>
                                <a href="tel:+2348001234567" class="mt-2 inline-block brand-text font-medium">+234 XXX XXX XXXX</a>
                            </div>
                        </div>

                        <div class="flex items-start">
                            <div class="flex-shrink-0 bg-[#e0f2fe] rounded-lg p-3">
                                <i class="fas fa-map-marker-alt text-xl brand-text"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-slate-900">Visit us</h3>
                                <p class="mt-1 text-slate-600">Our headquarters</p>
                                <p class="mt-2 text-slate-600">Nigeria</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Form -->
                <div class="bg-[#e0f2fe] rounded-3xl p-8">
                    <form class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                            <input type="text" required class="contact-input w-full rounded-xl p-4 focus:outline-none" placeholder="Your full name">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                            <input type="email" required class="contact-input w-full rounded-xl p-4 focus:outline-none" placeholder="name@example.com">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                            <input type="tel" class="contact-input w-full rounded-xl p-4 focus:outline-none" placeholder="Your phone number">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Message</label>
                            <textarea rows="5" required class="contact-input w-full rounded-xl p-4 focus:outline-none" placeholder="How can we help?"></textarea>
                        </div>
                        <button type="submit" class="btn-primary w-full py-4 rounded-xl font-medium text-lg">
                            Send Message
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-[#0f172a] text-slate-300 py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-12">
                <div>
                    <div class="flex items-center space-x-3">
                        @if ($logoUrl)
                            <img class="site-brand-image" src="{{ $logoUrl }}" alt="">
                        @else
                            <div class="bg-[#0369a1] w-10 h-10 rounded-lg flex items-center justify-center">
                                <i class="fas fa-fingerprint text-xl text-white"></i>
                            </div>
                        @endif
                        <span class="text-xl font-bold text-white">{{ config('app.name') }}</span>
                    </div>
                    <p class="mt-4 text-slate-300">
                        Secure identity verification solutions for professionals and businesses.
                    </p>
                    <div class="mt-6 flex space-x-4">
                        <a href="#" class="text-slate-300 hover:text-white transition-colors">
                            <i class="fab fa-twitter text-lg"></i>
                        </a>
                        <a href="#" class="text-slate-300 hover:text-white transition-colors">
                            <i class="fab fa-facebook text-lg"></i>
                        </a>
                        <a href="#" class="text-slate-300 hover:text-white transition-colors">
                            <i class="fab fa-linkedin text-lg"></i>
                        </a>
                        <a href="#" class="text-slate-300 hover:text-white transition-colors">
                            <i class="fab fa-instagram text-lg"></i>
                        </a>
                    </div>
                </div>

                <div>
                    <h3 class="text-base font-semibold text-white uppercase tracking-wider">Services</h3>
                    <ul class="mt-4 space-y-3">
                        <li><a href="#" class="hover:text-white transition-colors">NIN Verification</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">BVN Services</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">BVN Enrollment</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Business Registration</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Document Verification</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-base font-semibold text-white uppercase tracking-wider">Company</h3>
                    <ul class="mt-4 space-y-3">
                        <li><a href="#" class="hover:text-white transition-colors">About Us</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Careers</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Blog</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Partners</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Press</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="text-base font-semibold text-white uppercase tracking-wider">Legal</h3>
                    <ul class="mt-4 space-y-3">
                        <li><a href="#" class="hover:text-white transition-colors">Privacy Policy</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Terms of Service</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Cookie Policy</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Compliance</a></li>
                        <li><a href="#" class="hover:text-white transition-colors">Security</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-16 pt-8 border-t border-[#0369a1] text-center">
                <p class="text-sm text-slate-500">
                    &copy; 2023 {{ config('app.name') }}. All rights reserved.
                </p>
                <p class="mt-2 text-sm text-slate-500">
                    Secure identity verification partner for businesses and professionals.
                </p>
            </div>
        </div>
    </footer>

    <script>
        // Hide loader when page is loaded
        window.addEventListener('load', function() {
            const loader = document.getElementById('loader-wrapper');
            setTimeout(function() {
                loader.style.opacity = '0';
                setTimeout(function() {
                    loader.style.display = 'none';
                }, 500);
            }, 800);
        });

        // Add active class to nav links when scrolled to section
        document.addEventListener('DOMContentLoaded', function() {
            const navLinks = document.querySelectorAll('.nav-link');

            function updateActiveNavLink() {
                let fromTop = window.scrollY + 100;

                navLinks.forEach(link => {
                    let section = document.querySelector(link.getAttribute('href'));

                    if (section) {
                        if (section.offsetTop <= fromTop &&
                            section.offsetTop + section.offsetHeight > fromTop) {
                            link.classList.add('active');
                        } else {
                            link.classList.remove('active');
                        }
                    }
                });
            }

            window.addEventListener('scroll', updateActiveNavLink);
            updateActiveNavLink();
        });
    </script>
</body>
</html>
