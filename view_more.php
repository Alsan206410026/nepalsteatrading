<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Our Village Life</title>
  <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-emerald-50 text-gray-900 min-h-screen">
  <?php $header_is_home = false; include 'frontend/nepalitea_header.php'; ?>

  <main class="max-w-7xl mx-auto px-4 md:px-8 py-6 md:py-8">
    <section class="mb-8 rounded-2xl bg-gradient-to-r from-emerald-700 to-amber-600 text-white p-6 md:p-8 shadow-lg">
      <h1 class="text-3xl md:text-4xl font-bold">Our Village Life</h1>
      <p class="mt-2 text-white/90">Stories from the farm, field, and beyond.</p>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <aside class="lg:col-span-3">
        <div class="lg:sticky lg:top-28 rounded-2xl bg-white p-4 shadow-md border border-emerald-100">
          <h2 class="text-lg font-bold text-emerald-800 mb-3">Explore Sections</h2>
          <nav class="space-y-2">
            <a href="#buba" class="block px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-900 font-medium">Grandfather in the Farm</a>
            <a href="#aama" class="block px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-900 font-medium">Grandmother Harvesting</a>
            <a href="#mama" class="block px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-900 font-medium">Kiwi Sweetness Testing</a>
            <a href="#tea" class="block px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-900 font-medium">Tea Garden Hills</a>
            <a href="#chya" class="block px-3 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-900 font-medium">Tea Leaf Plucking</a>
            <a href="index.php#aboutpage" class="block mt-4 px-3 py-2 rounded-lg bg-amber-100 hover:bg-amber-200 text-amber-900 font-semibold">&larr; Go Back</a>
          </nav>
        </div>
      </aside>

      <section class="lg:col-span-9 space-y-6">
        <article id="buba" class="rounded-2xl bg-white p-4 md:p-5 shadow-md border border-gray-100 scroll-mt-28">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 items-center">
            <img src="photo/farm/buba.jpeg" alt="Grandfather in farm" class="w-full h-auto rounded-xl object-cover" />
            <p class="text-gray-700 leading-relaxed">
              Grandfather gently examines the fruits of his labor in the orchard. The farm stands as a testimony to decades of hard work, wisdom, and care for the land that feeds and supports our entire family.
            </p>
          </div>
        </article>

        <article id="aama" class="rounded-2xl bg-white p-4 md:p-5 shadow-md border border-gray-100 scroll-mt-28">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 items-center">
            <img src="photo/farm/aama.jpg" alt="Grandmother harvesting" class="w-full h-auto rounded-xl object-cover" />
            <p class="text-gray-700 leading-relaxed">
              Our grandmother reaches into the canopy of crops, with years of experience guiding her hands. Her connection to the farm is deep, rooted in tradition, care, and the rhythm of seasons.
            </p>
          </div>
        </article>

        <article id="mama" class="rounded-2xl bg-white p-4 md:p-5 shadow-md border border-gray-100 scroll-mt-28">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 items-center">
            <img src="photo/farm/testkiwi.jpg" alt="Kiwi test" class="w-full h-auto rounded-xl object-cover" />
            <p class="text-gray-700 leading-relaxed">
              Using modern tools like a refractometer, we test the sweetness of kiwi to ensure top-quality produce. It is a blend of tradition and technology, bringing scientific assurance to natural farming.
            </p>
          </div>
        </article>

        <article id="tea" class="rounded-2xl bg-white p-4 md:p-5 shadow-md border border-gray-100 scroll-mt-28">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 items-center">
            <img src="photo/farm/chya.jpg" alt="Tea hills" class="w-full h-auto rounded-xl object-cover" />
            <p class="text-gray-700 leading-relaxed">
              Rolling green hills are blanketed with vibrant tea bushes. The view not only refreshes the eyes but represents the harmony between climate, soil, and care - the essence of our local tea.
            </p>
          </div>
        </article>

        <article id="chya" class="rounded-2xl bg-white p-4 md:p-5 shadow-md border border-gray-100 scroll-mt-28">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-6 items-center">
            <img src="photo/farm/tea.jpg" alt="Tea plucking" class="w-full h-auto rounded-xl object-cover" />
            <p class="text-gray-700 leading-relaxed">
              In the early hours, villagers gather to pluck tea leaves with skill and precision. Each leaf tells the story of hard work, care, and a tradition that continues to support our local economy.
            </p>
          </div>
        </article>
      </section>
    </div>
  </main>

  <footer class="bg-gray-900 text-white py-10 px-4 md:px-8 mt-10">
    <div class="max-w-7xl mx-auto text-center">
      <p class="text-lg">&copy; 2025 Nepal's Tea Trading. All rights reserved.</p>
      <div class="mt-4 flex justify-center gap-6 flex-wrap">
        <a href="index.php#home" class="hover:text-emerald-400 transition font-semibold">Home</a>
        <a href="index.php#aboutpage" class="hover:text-emerald-400 transition font-semibold">About</a>
        <a href="index.php#products" class="hover:text-emerald-400 transition font-semibold">Products</a>
        <a href="index.php#contactpage" class="hover:text-emerald-400 transition font-semibold">Contact</a>
      </div>
    </div>
  </footer>

  <script src="nepalsteatrading.js"></script>
</body>
</html>
