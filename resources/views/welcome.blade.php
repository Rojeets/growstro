<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Growstro - Restaurant Management System</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-indigo-900 to-purple-900 min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="text-center">
            <h1 class="text-5xl font-extrabold text-white mb-4">Growstro</h1>
            <p class="text-xl text-indigo-200 mb-8">Restaurant Management System</p>
            <p class="text-lg text-indigo-300 max-w-2xl mx-auto mb-12">
                A complete restaurant management system with real-time kitchen display, customer ordering portal, and payment integration.
            </p>

            <div class="flex justify-center space-x-4">
                <a href="{{ route('login') }}" class="bg-white text-indigo-900 px-8 py-3 rounded-lg font-semibold hover:bg-indigo-50 transition">
                    Sign In
                </a>
                <a href="{{ route('register') }}" class="bg-indigo-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-indigo-700 transition">
                    Register
                </a>
                <a href="{{ route('customer.menu') }}" class="bg-purple-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-purple-700 transition">
                    Order Online
                </a>
            </div>
        </div>

        <div class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white/10 backdrop-blur rounded-xl p-6 text-white">
                <h3 class="text-xl font-bold mb-2">Real-Time Kitchen Display</h3>
                <p class="text-indigo-200">Kitchen screens update instantly when orders are placed using Laravel Reverb WebSockets.</p>
            </div>
            <div class="bg-white/10 backdrop-blur rounded-xl p-6 text-white">
                <h3 class="text-xl font-bold mb-2">Customer Portal</h3>
                <p class="text-indigo-200">Customers can browse the menu, place orders, and track their order status in real-time.</p>
            </div>
            <div class="bg-white/10 backdrop-blur rounded-xl p-6 text-white">
                <h3 class="text-xl font-bold mb-2">Payment Integration</h3>
                <p class="text-indigo-200">Integrated eSewa and Khalti payment gateways with callback verification and transaction status lookup.</p>
            </div>
        </div>

        <div class="mt-16 bg-white/10 backdrop-blur rounded-xl p-8 text-white">
            <h3 class="text-2xl font-bold mb-4">Demo Credentials</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="bg-white/5 rounded-lg p-4">
                    <p class="font-semibold">Owner</p>
                    <p class="text-sm text-indigo-200">Email: owner@demo.test</p>
                    <p class="text-sm text-indigo-200">Password: password</p>
                </div>
                <div class="bg-white/5 rounded-lg p-4">
                    <p class="font-semibold">Waiter</p>
                    <p class="text-sm text-indigo-200">Email: waiter1@demo.test</p>
                    <p class="text-sm text-indigo-200">Password: password</p>
                </div>
                <div class="bg-white/5 rounded-lg p-4">
                    <p class="font-semibold">Kitchen</p>
                    <p class="text-sm text-indigo-200">Email: kitchen@demo.test</p>
                    <p class="text-sm text-indigo-200">Password: password</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
