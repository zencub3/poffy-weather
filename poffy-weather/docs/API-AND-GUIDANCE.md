# API integration and guidance review

## External data

| Integration | Request and use | Cache / failure behavior |
| --- | --- | --- |
| PSGC | `https://psgc.cloud/api/municipalities` and `/cities`; select Cagayan prefix `02015`, deduplicate codes and sort names | Validated list cached for 24 hours; timeouts, retries and response validation; bundled locality seed permits local setup |
| Geocoding | Open-Meteo geocoding search; match Philippine Cagayan locations and valid coordinates | Interactive `locations:map` reviews candidates before saving; never overwrite verified coordinates automatically |
| Historical weather | `https://archive-api.open-meteo.com/v1/archive`; daily values, Asia/Manila, °C / mm / km/h, 2021–2025 | Validate complete dates and field lengths; store unique location/date rows atomically; sync skips complete localities unless `--force` |
| Current weather | `https://api.open-meteo.com/v1/forecast`; apparent temperature, precipitation, wind gusts and a WMO weather code for both modes | New request per play; timestamp and units validated; saved rounds keep their weather snapshot; failures return a retry message |

Sources: [Open-Meteo archive](https://open-meteo.com/en/docs/historical-weather-api),
[Open-Meteo current](https://open-meteo.com/en/docs), [PSGC API](https://psgc.cloud/api).
Reanalysis and current model estimates are not guaranteed readings from an on-site
station and do not establish disaster occurrence, landfall, or damage.

## Classification review — December 6, 2026

The existing internal analysis keys use these **project selection cutoffs**:
maximum air temperature 32/35°C, daily precipitation 50/100 mm, and maximum gust
40/60 km/h. These thresholds weight quiz topics. Legacy code keys such as
`extreme_heat_days` must not be presented as an official warning classification.

[PAGASA heat index guidance](https://www.pagasa.dost.gov.ph/weather/heat-index)
combines temperature and humidity. The
[DOST explanation](https://www.dost.gov.ph/knowledge-resources/news/86-2025-news/3971-iheatmap-an-online-monitoring-guide-for-heat-index.html)
lists heat-index bands, including Danger at 42–51°C. These are not daily air
temperature bands. Open-Meteo apparent temperature is also not automatically an
official PAGASA heat-index reading.

[PAGASA warning legends](https://pagasa.dost.gov.ph/learnings/legend) use defined
warning products, durations and wind measures. Daily rain accumulation and a local
maximum gust cannot be substituted for short-duration rainfall warnings or cyclone
sustained-wind classification. The app therefore shows numerical observations and
modeled archive extremes rather than assigning official disaster warnings.

Historical questions assess evidence, units, and interpretation. Current questions
use the local estimate to choose and frame short preparedness scenarios. The app
uses model values to order the scenarios, and official advisories give players
the current warning information. Each result explanation links to its guidance.

- Heat and hydration. [Department of Health health advisories](https://armm.doh.gov.ph/images/HealthProgram_ICON/Philippine-Health-Advisories.pdf#page=83)
- Thunder and shelter. [National Weather Service lightning safety](https://www.weather.gov/safety/lightning-tips)
- Local weather advisories. [PAGASA Northern Luzon forecast](https://www.pagasa.dost.gov.ph/regional-forecast/nlprsd)
- Wind preparation and evacuation. [Baguio City disaster preparedness](https://www.cdrrmo.baguio.gov.ph/advisory/hazards)
- Flooded roads and emergency supplies. [Quezon City disaster preparedness](https://quezoncity.gov.ph/departments/quezon-city-disaster-and-risk-reduction-management-office/)
