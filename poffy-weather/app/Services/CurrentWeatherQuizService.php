<?php

namespace App\Services;

use App\Exceptions\CurrentWeatherUnavailable;
use App\Models\Location;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class CurrentWeatherQuizService
{
    private const VARIABLES = [
        'apparent_temperature' => ['°C', -150, 150],
        'precipitation' => ['mm', 0, 500],
        'wind_gusts_10m' => ['km/h', 0, 500],
        'weather_code' => ['wmo code', 0, 99],
    ];

    private const HEAT_GUIDANCE = 'https://armm.doh.gov.ph/images/HealthProgram_ICON/Philippine-Health-Advisories.pdf#page=83';

    private const LIGHTNING_GUIDANCE = 'https://www.weather.gov/safety/lightning-tips';

    private const LOCAL_ADVISORIES = 'https://www.pagasa.dost.gov.ph/regional-forecast/nlprsd';

    private const LOCAL_PREPAREDNESS = 'https://www.cdrrmo.baguio.gov.ph/advisory/hazards';

    private const FLOOD_AND_GO_BAG = 'https://quezoncity.gov.ph/departments/quezon-city-disaster-risk-reduction-management-office/';

    public function generate(Location $location, bool $currentOnly = false): Collection
    {
        [$current, $time] = $this->fetchCurrentWeather($location);
        $feelsLike = number_format($current['apparent_temperature'], 1);
        $rain = (float) $current['precipitation'];
        $gust = number_format($current['wind_gusts_10m'], 1);
        $thunderstorm = in_array((int) $current['weather_code'], [95, 96, 99], true);
        $heat = $current['apparent_temperature'] >= 32;

        $prefix = "Open-Meteo estimate for {$location->name}, ".$time->format('M j, Y, g:i A').' (Asia/Manila). ';
        $context = [
            'kind' => 'current',
            'preparedness' => true,
            'measured_at' => $time->toIso8601String(),
            'fetched_at' => now()->toIso8601String(),
            'measurements' => $current,
        ];

        $rainQuestion = $rain > 0
            ? $this->question('LIVE-RAIN-PLAN', 'rainfall',
                'The model reports '.number_format($rain, 2).' mm of recent precipitation. Your usual walk home goes through a low spot. What should you do before leaving?',
                [
                    'Check local road updates and choose a route that avoids the low spot if it is flooded.',
                    'Wait inside for the rain to ease, then take the usual route.',
                    'Wear rain boots and ask a friend to walk the usual route with you.',
                    'Take the shortcut through the low spot to spend less time outside.',
                ],
                'Rain can stop while a road is still flooded. Check current conditions and stay out of flooded roads.',
                self::FLOOD_AND_GO_BAG)
            : $this->question('LIVE-RAIN-PLAN', 'rainfall',
                'The model reports no recent precipitation. You have an outdoor activity later. What should you do before leaving?',
                [
                    'Check the latest local forecast and decide where to go if the weather changes.',
                    'Bring a raincoat and keep the original plan for now.',
                    'Ask someone nearby if it looks like rain.',
                    'Leave the rain gear at home because the last update was dry.',
                ],
                'A dry update describes one time and place. Check the forecast for the hours you will be out and plan where you can shelter.',
                self::LOCAL_ADVISORIES);

        $heatQuestion = $this->question('LIVE-HEAT-PLAN', 'heat',
            "The model says it feels like {$feelsLike}°C. ".($heat
                ? 'Your friends want to play a long game outdoors. Which plan is safest in the heat?'
                : 'You are planning an outdoor game later. What should you do if it feels hotter by game time?'),
            [
                'Move the game to a cooler time or an indoor space and bring water.',
                'Keep the same time, bring water and take breaks in the shade.',
                'Wear a hat and play at the usual time with one water break.',
                'Keep the full game outdoors and save the water break for afterward.',
            ],
            'Moving hard exercise to a cooler time reduces heat exposure. Bring water and take shaded breaks before you overheat.',
            self::HEAT_GUIDANCE);

        $windQuestion = $this->question('LIVE-WIND-PLAN', 'strong_wind',
            "The modeled gust is {$gust} km/h. If stronger winds are expected later, what should you do with loose items outside while it is still safe?",
            [
                'Bring light items indoors and secure what you cannot move.',
                'Move light items against a wall and leave heavier ones where they are.',
                'Put the loose items under the porch roof.',
                'Leave the items out and bring them in once the wind picks up.',
            ],
            'Bring in or secure loose objects before strong winds arrive. Once winds are strong, stay indoors.',
            self::LOCAL_PREPAREDNESS);

        $lightningQuestion = $this->question('LIVE-THUNDER-SHELTER', 'rainfall',
            ($thunderstorm ? 'The model indicates a thunderstorm. ' : 'Imagine a storm develops after this update. ').
                'You hear thunder during an outdoor game. Where should you go right away?',
            [
                'Inside the nearby school building.',
                'Under the open-sided court roof.',
                'Under a large tree near the field.',
                'Stay on the field and check the weather on your phone.',
            ],
            'Go into a sturdy enclosed building as soon as you hear thunder. An open shelter or tree leaves you exposed to lightning.',
            self::LIGHTNING_GUIDANCE);

        $first = match (true) {
            $thunderstorm => $lightningQuestion,
            $current['wind_gusts_10m'] >= 35 => $windQuestion,
            $rain > 0 => $rainQuestion,
            $heat => $heatQuestion,
            default => $rainQuestion,
        };

        $questions = collect([$rainQuestion, $heatQuestion, $thunderstorm ? $lightningQuestion : $windQuestion]);

        if ($currentOnly) {
            $questions = $questions->concat([
                $thunderstorm ? $windQuestion : $lightningQuestion,
                $this->question('LIVE-FLOODED-ROAD', 'rainfall',
                    'Floodwater covers your usual route home, but you know a dry route. What should you do?',
                    [
                        'Turn back and take a safe route that avoids the floodwater.',
                        'Wait away from the water and see if the road clears.',
                        'Follow the route of someone who has already crossed.',
                        'Cross at the edge where the water looks shallow.',
                    ],
                    'Floodwater can hide holes or have a stronger current than it appears. Keep out of it and use a safe route.',
                    self::FLOOD_AND_GO_BAG),
                $this->question('LIVE-HEAT-WATER', 'heat',
                    "The model says it feels like {$feelsLike}°C. Which water plan is best for a long outdoor walk?",
                    [
                        'Bring water and take regular drink breaks along the way.',
                        'Bring water and take one scheduled break halfway.',
                        'Bring water but wait until you feel thirsty to drink.',
                        'Plan to buy a drink after arriving.',
                    ],
                    'Drink water throughout the walk. Regular breaks help you stay hydrated before you feel thirsty.',
                    self::HEAT_GUIDANCE),
                $this->question('LIVE-THUNDER-RETURN', 'rainfall',
                    'If you took shelter during a thunderstorm and the rain stops, when can you go back outside to play?',
                    [
                        'Wait at least 30 minutes after the last thunder.',
                        'Wait until the rain stops and the clouds start to clear.',
                        'Go out when the court dries enough to use.',
                        'Resume as soon as the rain lets up.',
                    ],
                    'Lightning can still strike after rain stops. Stay inside for at least 30 minutes after the last thunder.',
                    self::LIGHTNING_GUIDANCE),
                $this->question('LIVE-ADVISORY', 'general',
                    'A friend sends a weather screenshot with no date. How can you check whether an advisory applies to your area now?',
                    [
                        'Check PAGASA or your local disaster office for a current advisory naming your area.',
                        'Check the latest general weather story for the province.',
                        'Ask your friend when the screenshot was shared.',
                        'Go by the screenshot if it shows familiar places.',
                    ],
                    'Official advisories name the affected areas and show when they were issued. Check both before acting or sharing.',
                    self::LOCAL_ADVISORIES),
                $this->question('LIVE-GO-BAG', 'general',
                    'If storms could cause a power outage and someone at home takes daily medicine, which group of items should go in your emergency bag first?',
                    [
                        'Drinking water, essential medicines, a flashlight and spare batteries.',
                        'Drinking water, a flashlight, spare batteries and a raincoat.',
                        'A raincoat, a phone charger and a change of clothes.',
                        'A change of clothes, a school notebook and snacks.',
                    ],
                    'Pack essentials you can use without power. Keep drinking water, medicines you need and a working light easy to grab.',
                    self::FLOOD_AND_GO_BAG),
                $this->question('LIVE-EVACUATION', 'rainfall',
                    'If your barangay tells your street to evacuate because of rising water, what should you do?',
                    [
                        'Follow the barangay’s route and leave promptly for the designated shelter.',
                        'Pack a few more belongings and then head to the designated shelter.',
                        'Wait for a neighbor to confirm the instruction in person.',
                        'Stay until you see water entering your home.',
                    ],
                    'Leave promptly when officials tell you to evacuate. Waiting can allow rising water to cut off safe routes.',
                    self::LOCAL_PREPAREDNESS),
            ]);
        }

        return collect([$first])->concat($questions->where('code', '!=', $first['code'])->shuffle())
            ->map(function (array $question) use ($prefix, $context) {
                $question['scenario'] = $prefix.$question['scenario'];
                $question['weather_context'] = $context;

                return $question;
            })->values();
    }

    private function fetchCurrentWeather(Location $location): array
    {
        try {
            if ($location->latitude === null || $location->longitude === null || abs($location->latitude) > 90 || abs($location->longitude) > 180) {
                throw new CurrentWeatherUnavailable('The locality has no valid coordinates.');
            }

            $response = Http::timeout(config('services.open_meteo.timeout', 15))
                ->get(config('services.open_meteo.current_url'), [
                    'latitude' => $location->latitude,
                    'longitude' => $location->longitude,
                    'current' => implode(',', array_keys(self::VARIABLES)),
                    'temperature_unit' => 'celsius',
                    'wind_speed_unit' => 'kmh',
                    'precipitation_unit' => 'mm',
                    'timezone' => 'Asia/Manila',
                    'forecast_days' => 1,
                ])->throw();

            $current = $response->json('current');
            $units = $response->json('current_units');

            foreach (self::VARIABLES as $field => [$unit, $min, $max]) {
                $value = $current[$field] ?? null;
                if (! is_numeric($value) || ! is_finite((float) $value) || ($units[$field] ?? null) !== $unit || $value < $min || $value > $max) {
                    throw new CurrentWeatherUnavailable("Open-Meteo returned an invalid {$field} value.");
                }
            }

            $date = CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $current['time'] ?? '', 'Asia/Manila');
            if (! $date || $date->format('Y-m-d\TH:i') !== $current['time'] || $response->json('timezone') !== 'Asia/Manila' || $date->lt(now()->subMinutes(90)) || $date->gt(now()->addMinutes(15))) {
                throw new CurrentWeatherUnavailable('Current weather is out of date.');
            }

            return [$current, $date];
        } catch (Throwable $exception) {
            throw new CurrentWeatherUnavailable('The latest weather update is unavailable. Please try starting the round again shortly.', previous: $exception);
        }
    }

    // Choices are authored from most protective to least protective.
    private function question(string $code, string $category, string $scenario, array $actions, string $explanation, string $source): array
    {
        $ratings = [100, 65, 40, 0];
        $choices = collect($actions)->map(fn ($action, $index) => [
            'id' => $index,
            'text' => $action,
            'closeness' => $ratings[$index],
        ])->shuffle()->values();

        return [
            'id' => null,
            'code' => $code,
            'category' => $category,
            'difficulty' => 'easy',
            'scenario' => $scenario,
            'explanation' => $explanation,
            'choices' => $choices->map(fn ($choice) => ['id' => $choice['id'], 'text' => $choice['text']])->all(),
            'correct_index' => $choices->search(fn ($choice) => $choice['id'] === 0),
            'closeness' => $choices->pluck('closeness')->all(),
            'source_url' => $source,
        ];
    }
}
