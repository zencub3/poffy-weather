<section class="rank-section" aria-labelledby="rank-heading">
    <div class="section-heading"><div><p class="eyebrow">Meet the weather crew</p><h2 id="rank-heading">A cat for every chapter.</h2></div><p>Build your knowledge. Find your cat.<br>Aaron Clerf is reserved for a perfect round.</p></div>
    <div class="rank-gallery">
    @foreach (array_reverse(config('ranks')) as $profile)
        <article class="rank-tile">
            <div class="rank-photo"><img src="{{ asset('images/ranks/'.$profile['image']) }}" alt="{{ $profile['name'] }} cat portrait" width="400" height="400" loading="lazy" decoding="async" @class(['upside-cat' => $profile['name'] === 'Curious Kitten'])></div>
            <p class="eyebrow">{{ $profile['minimum'] === 100 ? 'Rare · 100/100' : $profile['minimum'].'+ closeness score' }}</p><h3>{{ $profile['name'] }}</h3><p>{{ $profile['caption'] }}</p>
        </article>
    @endforeach
    </div>
</section>
