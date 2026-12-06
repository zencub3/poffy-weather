# Poffy — presentation speaker outline

Status: speaker notes for the [eight-page presentation PDF](../output/pdf/poffy-presentation.pdf), rendered and visually inspected. The user requested GitHub updates only; these materials stay in the repository.

Rebuild with Python 3, `reportlab==4.2.5` and Pillow using `python3 docs/build_presentation.py`. These optional document dependencies are separate from the Laravel application.

## 1. Cover: Poffy — learn your locality’s weather

Use the supplied Weather Guardian cat as the subject image. Introduce Poffy as
an educational weather-data quiz for Cagayan. State that it is not an alert system.

## 2. The problem: weather numbers need context

Explain the difference between air temperature and heat index, accumulated rain
and rainfall intensity, and a local gust and cyclone classification. Reference
the official links in API-AND-GUIDANCE.md. Do not claim a disaster occurred from
an archived numerical value alone.

## 3. Coverage: 29 localities, five years

The local database contains 52,954 daily records: 29 localities × 1,826 days,
January 1, 2021 through December 31, 2025. These are Open-Meteo model estimates.
Show the locality selector and one dated archive question.

## 4. A round combines history with the latest update

Mixed follows seven historical questions with three practical weather safety
decisions. Current Weather uses ten preparedness scenarios. Each new play gets a
local Open-Meteo update and puts the most relevant scenario first. Results explain
what to do and give players an official guidance link.

## 5. Closer answers earn more points

Numerical answers use absolute error. Conceptual answers use an authored credit
rubric. Random point ranges preserve closeness order and remain fixed during a
round. Show raw points, exact-answer accuracy, and the normalized score separately.

## 6. Five real cats reward progress

Show the five supplied portraits. Explain the existing rank thresholds: 0, 40,
60, 80 and 100. Aaron Clerf requires every answer to be exact. This is a skill
requirement, not a separate random rank draw.

## 7. What the implementation verifies

89 automated tests cover API validation, storage, grading, guest ownership,
CSRF, duplicate submissions, failures and Philippine midnight rollover. The
archive audit verifies date coverage for all 29 localities. Local timings are
recorded in verification.json and are not a production load test.

## 8. Demonstration and remaining work

Follow DEMO-AND-UAT.md for the live flow. Explain the sourced fun-fact cards.
Disclose that participant UAT and browser/real-phone visual review remain pending.
There is no hosted deployment, per the user's instruction. Show the GitHub
checklist and invite reviewers to test the local application.

## Sources

- https://open-meteo.com/en/docs/historical-weather-api
- https://open-meteo.com/en/docs
- https://psgc.cloud/api
- https://www.pagasa.dost.gov.ph/weather/heat-index
- https://pagasa.dost.gov.ph/learnings/legend
- Local verification.json and the automated test suite; no invented participant results.
