<section class="rank-section" id="ranks" aria-labelledby="rank-heading">
    <div class="section-heading">
        <h2 id="rank-heading">Meet the ranks</h2>
        <p>Your closeness score determines your cat. Aaron Clerf requires a perfect round.</p>
    </div>
    <div class="rank-gallery">
        @foreach (array_reverse(config('ranks')) as $profile)
            <article @class(['rank-tile', 'rank-rare' => $profile['minimum'] === 100])>
                <div class="rank-photo">
                    <img src="{{ asset('images/ranks/'.pathinfo($profile['image'], PATHINFO_FILENAME).'.webp') }}"
                        alt="" width="480" height="480" loading="lazy" decoding="async"
                        @class(['upside-cat' => $profile['name'] === 'Curious Kitten', 'guardian-cat' => $profile['name'] === 'Weather Guardian', 'explorer-cat' => $profile['name'] === 'Weather Explorer'])>
                    @if ($profile['minimum'] === 100)
                        <span class="rare-marker">Perfect round</span>
                    @endif
                </div>
                <div class="rank-details">
                    <h3>{{ $profile['name'] }}</h3>
                    <p>{{ $profile['minimum'] === 100 ? '100 / 100' : $profile['minimum'].'+ closeness score' }}</p>
                </div>
            </article>
        @endforeach
    </div>
</section>
