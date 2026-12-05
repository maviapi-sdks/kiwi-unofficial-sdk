<?php

// Unofficial Kiwi.com API client for PHP.
// Not affiliated with Kiwi.com. Endpoint reference: https://maviapi.com/apis/kiwi

declare(strict_types=1);

namespace KiwiSdk;

/** An error status answered by the API. */
class ApiError extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
    ) {
        parent::__construct("$status $errorCode: $message", $status);
    }
}

class KiwiClient
{
    public const DEMO_KEY = 'mvk_test_playground_5f3c1a8d';

    private string $apiKey;
    private string $baseUrl;

    /**
     * With no $apiKey it uses the MAVIAPI_API_KEY environment variable, then the
     * shared demo key.
     */
    public function __construct(?string $apiKey = null, ?string $baseUrl = null, private int $timeout = 120)
    {
        $this->apiKey = $apiKey ?: (getenv('MAVIAPI_API_KEY') ?: self::DEMO_KEY);
        $root = $baseUrl ?: (getenv('MAVIAPI_BASE_URL') ?: 'https://api.maviapi.com');
        $this->baseUrl = rtrim($root, '/') . '/v1/sites/kiwi';
    }

    /**
     * Airports within a radius of a point, nearest first, with distance, city, country,
     * time zone and Kiwi popularity.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $lat (number): latitude of the point, decimal degrees
     *   $lon (number): longitude of the point, decimal degrees
     *   $radius_km (number): search radius in km (default 150, max 500)
     *   $include_inactive (string): "true" also returns airports Kiwi sells no flights
     *     from (small airfields, military fields). One of: false, true
     *   $limit (integer): Rows in one page, 1 to 50 (default 50)
     *   $offset (integer): Rows to skip before the page starts (default 0)
     *   $fields (string): Row fields to keep in a list answer, comma separated (at most
     *     50). A dot reaches into an object, or into each object of an array (venue.city).
     *     A name no row has is a 400 that lists the fields a row has
     *   $cursor (string): pagination.next_cursor of the previous page, sent with the
     *     same other params: the next page of the same stored copy of the list, so a walk
     *     never skips or repeats a row when the cache refreshes or the site reorders. A
     *     cursor for other params is 400 invalid_cursor; a copy that is gone is 410
     *     cursor_expired (start again without cursor)
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function airportsNear(?float $lat = null, ?float $lon = null, ?float $radius_km = null, ?string $include_inactive = null, ?int $limit = null, ?int $offset = null, ?string $fields = null, ?string $cursor = null, ?int $max_age = null): array
    {
        return $this->get('/airports-near', ['lat' => $lat, 'lon' => $lon, 'radius_km' => $radius_km, 'include_inactive' => $include_inactive, 'limit' => $limit, 'offset' => $offset, 'fields' => $fields, 'cursor' => $cursor, 'max_age' => $max_age]);
    }

    /**
     * The cheapest flight to every destination city from a place, like kiwi.com's
     * 'anywhere' search.
     *
     * One row per city, in the order of sort; the set of cities differs a little per sort.
     * Round trips include nights and return date.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $from (string): origin. A 3-letter upper-case code is an airport (else a metro
     *     city code such as LON), an upper-case 2-letter code a country (else a continent
     *     such as EU); otherwise a name of any place type, case and accent insensitive, or
     *     a search id from /places-any (Airport:CRL, Country:TR). Unclear or unknown
     *     values answer 400 with candidates
     *   $to (string): optional broad scope for the destinations: a country, subdivision,
     *     region or continent (code, name or search id); 'anywhere' for every destination
     *   $date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
     *     days from today
     *   $date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
     *     to date_from
     *   $return_from (string): start of the return window, YYYY-MM-DD; set it for a
     *     round trip, omit for one-way
     *   $return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults
     *     to return_from
     *   $min_price (string): lowest price per destination, in currency
     *   $max_price (string): highest price per destination, in currency
     *   $max_stops (string): most stops per leg (0 = direct only); omit for any
     *   $adults (integer): adult passengers (1-9)
     *   $children (integer): child passengers (0-8)
     *   $infants (integer): infant passengers, at most one per adult
     *   $sort (string): which flight represents each city and the order of the cities:
     *     PRICE (cheapest first), POPULARITY (kiwi.com's popular destinations first),
     *     QUALITY, DURATION or DATE. The set of cities differs a little per sort. One of:
     *     PRICE, POPULARITY, QUALITY, DURATION, DATE
     *   $currency (string): price currency, 3-letter ISO code; min_price and max_price
     *     use it too
     *   $expand (integer): attach the top 3 itineraries (segments, airlines, booking
     *     link) to the destinations ranked 1 to N; 0 = none
     *   $limit (integer): Rows in one page, 1 to 1000 (default 50)
     *   $offset (integer): Rows to skip before the page starts (default 0)
     *   $fields (string): Row fields to keep in a list answer, comma separated (at most
     *     50). A dot reaches into an object, or into each object of an array (venue.city).
     *     A name no row has is a 400 that lists the fields a row has
     *   $cursor (string): pagination.next_cursor of the previous page, sent with the
     *     same other params: the next page of the same stored copy of the list, so a walk
     *     never skips or repeats a row when the cache refreshes or the site reorders. A
     *     cursor for other params is 400 invalid_cursor; a copy that is gone is 410
     *     cursor_expired (start again without cursor)
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function explore(?string $from = null, ?string $to = null, ?string $date_from = null, ?string $date_to = null, ?string $return_from = null, ?string $return_to = null, ?string $min_price = null, ?string $max_price = null, ?string $max_stops = null, ?int $adults = null, ?int $children = null, ?int $infants = null, ?string $sort = null, ?string $currency = null, ?int $expand = null, ?int $limit = null, ?int $offset = null, ?string $fields = null, ?string $cursor = null, ?int $max_age = null): array
    {
        return $this->get('/explore', ['from' => $from, 'to' => $to, 'date_from' => $date_from, 'date_to' => $date_to, 'return_from' => $return_from, 'return_to' => $return_to, 'min_price' => $min_price, 'max_price' => $max_price, 'max_stops' => $max_stops, 'adults' => $adults, 'children' => $children, 'infants' => $infants, 'sort' => $sort, 'currency' => $currency, 'expand' => $expand, 'limit' => $limit, 'offset' => $offset, 'fields' => $fields, 'cursor' => $cursor, 'max_age' => $max_age]);
    }

    /**
     * The cheapest flight to every destination city from a place, with that flight's
     * details on every row.
     *
     * Same filters and destination fields as /explore. At most the first 200 cities. Round
     * trips include the return leg.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $from (string): origin. A 3-letter upper-case code is an airport (else a metro
     *     city code such as LON), an upper-case 2-letter code a country (else a continent
     *     such as EU); otherwise a name of any place type, case and accent insensitive, or
     *     a search id from /places-any. Unclear or unknown values answer 400 with
     *     candidates
     *   $to (string): optional broad scope for the destinations: a country, subdivision,
     *     region or continent (code, name or search id); 'anywhere' for every destination
     *   $date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
     *     days from today
     *   $date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
     *     to date_from
     *   $return_from (string): start of the return window, YYYY-MM-DD; set it for a
     *     round trip, omit for one-way
     *   $return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults
     *     to return_from
     *   $min_price (string): lowest price per destination, in currency
     *   $max_price (string): highest price per destination, in currency
     *   $max_stops (string): most stops per leg (0 = direct only); omit for any
     *   $adults (integer): adult passengers (1-9)
     *   $children (integer): child passengers (0-8)
     *   $infants (integer): infant passengers, at most one per adult
     *   $sort (string): order of the cities (and which flight sets the destination
     *     price): PRICE (cheapest first), POPULARITY, QUALITY, DURATION or DATE. The
     *     flight on each row is that city's cheapest itinerary. One of: PRICE, POPULARITY,
     *     QUALITY, DURATION, DATE
     *   $currency (string): price currency, 3-letter ISO code; min_price and max_price
     *     use it too
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function exploreDetailed(?string $from = null, ?string $to = null, ?string $date_from = null, ?string $date_to = null, ?string $return_from = null, ?string $return_to = null, ?string $min_price = null, ?string $max_price = null, ?string $max_stops = null, ?int $adults = null, ?int $children = null, ?int $infants = null, ?string $sort = null, ?string $currency = null, ?int $max_age = null): array
    {
        return $this->get('/explore-detailed', ['from' => $from, 'to' => $to, 'date_from' => $date_from, 'date_to' => $date_to, 'return_from' => $return_from, 'return_to' => $return_to, 'min_price' => $min_price, 'max_price' => $max_price, 'max_stops' => $max_stops, 'adults' => $adults, 'children' => $children, 'infants' => $infants, 'sort' => $sort, 'currency' => $currency, 'max_age' => $max_age]);
    }

    /**
     * Kiwi locations of one type matching a name or IATA code, best match first.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $q (string): search term (place name or IATA code)
     *   $type (string): location type to search: city, airport, country, region or
     *     subdivision. One of: city, airport, country, region, subdivision
     *   $limit (integer): Rows in one page, 1 to 200 (default 50)
     *   $offset (integer): Rows to skip before the page starts (default 0)
     *   $fields (string): Row fields to keep in a list answer, comma separated (at most
     *     50). A dot reaches into an object, or into each object of an array (venue.city).
     *     A name no row has is a 400 that lists the fields a row has
     *   $cursor (string): pagination.next_cursor of the previous page, sent with the
     *     same other params: the next page of the same stored copy of the list, so a walk
     *     never skips or repeats a row when the cache refreshes or the site reorders. A
     *     cursor for other params is 400 invalid_cursor; a copy that is gone is 410
     *     cursor_expired (start again without cursor)
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function places(?string $q = null, ?string $type = null, ?int $limit = null, ?int $offset = null, ?string $fields = null, ?string $cursor = null, ?int $max_age = null): array
    {
        return $this->get('/places', ['q' => $q, 'type' => $type, 'limit' => $limit, 'offset' => $offset, 'fields' => $fields, 'cursor' => $cursor, 'max_age' => $max_age]);
    }

    /**
     * Kiwi locations of every type matching a name or code, best match first; each row has
     * its country and a search_id for the flight searches.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $q (string): place name or code (case and accent insensitive)
     *   $type (string): optional filter, one type or a comma list of city, airport,
     *     country, subdivision, region, continent, autonomous_territory, special,
     *     tourist_region. Omit for every type
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function placesAny(?string $q = null, ?string $type = null, ?int $max_age = null): array
    {
        return $this->get('/places-any', ['q' => $q, 'type' => $type, 'max_age' => $max_age]);
    }

    /**
     * One Kiwi location by id or code: name, type, codes, city, country, region,
     * continent, time zone, population and coordinates.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $id (string, required): a Kiwi location id: an airport code (CRL), a city id
     *     (london_gb), a country code (GB), a subdivision (FL_US), a continent (europe),
     *     or a search id (Airport:CRL, City:london_gb)
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function placesById(string $id, ?int $max_age = null): array
    {
        return $this->get('/places/{id}', ['id' => $id, 'max_age' => $max_age]);
    }

    /**
     * Checks one itinerary from a search again before booking: still on sale, current
     * total price and a fresh booking link.
     *
     * Never cached. Returns fetched_at and expires_at for the new quote.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $id (string): the itinerary id (`id`) of a search row, one-way or return
     *   $currency (string): price currency, 3-letter ISO code; pass the currency of the
     *     original search to compare with quoted_price
     *   $adults (integer): adult passengers (1-9)
     *   $children (integer): child passengers (0-8)
     *   $infants (integer): infant passengers, at most one per adult
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function revalidate(?string $id = null, ?string $currency = null, ?int $adults = null, ?int $children = null, ?int $infants = null, ?int $max_age = null): array
    {
        return $this->get('/revalidate', ['id' => $id, 'currency' => $currency, 'adults' => $adults, 'children' => $children, 'infants' => $infants, 'max_age' => $max_age]);
    }

    /**
     * Published city-pair routes (cheap-flights pages) from one of Kiwi's route sitemaps,
     * in sitemap order.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $page (integer): which route sitemap to read, 0-based; Kiwi splits about 50k
     *     routes per file across many files
     *   $limit (integer): Rows in one page, 1 to 200 (default 50)
     *   $offset (integer): Rows to skip before the page starts (default 0)
     *   $fields (string): Row fields to keep in a list answer, comma separated (at most
     *     50). A dot reaches into an object, or into each object of an array (venue.city).
     *     A name no row has is a 400 that lists the fields a row has
     *   $cursor (string): pagination.next_cursor of the previous page, sent with the
     *     same other params: the next page of the same stored copy of the list, so a walk
     *     never skips or repeats a row when the cache refreshes or the site reorders. A
     *     cursor for other params is 400 invalid_cursor; a copy that is gone is 410
     *     cursor_expired (start again without cursor)
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function routes(?int $page = null, ?int $limit = null, ?int $offset = null, ?string $fields = null, ?string $cursor = null, ?int $max_age = null): array
    {
        return $this->get('/routes', ['page' => $page, 'limit' => $limit, 'offset' => $offset, 'fields' => $fields, 'cursor' => $cursor, 'max_age' => $max_age]);
    }

    /**
     * Flight itineraries for one departure day (and optional return day): prices,
     * airlines, segments, local and UTC times and booking links, as kiwi.com ranks them
     * (at most 25 per search).
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $from (string): origin: place name, IATA code or Kiwi id (london, LHR,
     *     City:london_gb)
     *   $to (string): destination: place name, IATA code or Kiwi id
     *   $date (string): outbound departure date, YYYY-MM-DD; defaults to 30 days from
     *     today. A past date gives an empty list
     *   $return_date (string): inbound departure date, YYYY-MM-DD; set it for a round
     *     trip, omit for one-way
     *   $adults (integer): adult passengers (1-9)
     *   $children (integer): child passengers (0-9)
     *   $infants (integer): infant passengers (0-9, at most one per adult)
     *   $cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
     *   $sort (string): result ordering: QUALITY, PRICE or DURATION. One of: QUALITY,
     *     PRICE, DURATION
     *   $currency (string): price currency (ISO code)
     *   $limit (integer): Rows in one page, 1 to 200 (default 50)
     *   $offset (integer): Rows to skip before the page starts (default 0)
     *   $fields (string): Row fields to keep in a list answer, comma separated (at most
     *     50). A dot reaches into an object, or into each object of an array (venue.city).
     *     A name no row has is a 400 that lists the fields a row has
     *   $cursor (string): pagination.next_cursor of the previous page, sent with the
     *     same other params: the next page of the same stored copy of the list, so a walk
     *     never skips or repeats a row when the cache refreshes or the site reorders. A
     *     cursor for other params is 400 invalid_cursor; a copy that is gone is 410
     *     cursor_expired (start again without cursor)
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function search(?string $from = null, ?string $to = null, ?string $date = null, ?string $return_date = null, ?int $adults = null, ?int $children = null, ?int $infants = null, ?string $cabin = null, ?string $sort = null, ?string $currency = null, ?int $limit = null, ?int $offset = null, ?string $fields = null, ?string $cursor = null, ?int $max_age = null): array
    {
        return $this->get('/search', ['from' => $from, 'to' => $to, 'date' => $date, 'return_date' => $return_date, 'adults' => $adults, 'children' => $children, 'infants' => $infants, 'cabin' => $cabin, 'sort' => $sort, 'currency' => $currency, 'limit' => $limit, 'offset' => $offset, 'fields' => $fields, 'cursor' => $cursor, 'max_age' => $max_age]);
    }

    /**
     * Flight itineraries for departure (and optional return) date windows, with prices,
     * airlines and booking links.
     *
     * At most cap (50) itineraries, in the order of sort. capped is true when kiwi.com had
     * more for the search than were returned, so narrow the search (dates, places, price,
     * stops) to see the rest.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $from (string): origin. A 3-letter upper-case code is an airport, searched
     *     together with the other airports of its metro area as kiwi.com does (IST also
     *     finds SAW), else a metro city code such as LON; an upper-case 2-letter code a
     *     country (else a continent such as EU); otherwise a name of any place type (city,
     *     airport, subdivision, country, region, continent), case and accent insensitive,
     *     or a search id from /places-any (Airport:CRL, Country:TR). Unclear or unknown
     *     values answer 400 with candidates
     *   $to (string): destination, same rules as from, plus 'anywhere'
     *   $date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
     *     days from today
     *   $date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
     *     to date_from
     *   $return_from (string): start of the return window, YYYY-MM-DD; set it for a
     *     round trip, omit for one-way
     *   $return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults
     *     to return_from
     *   $min_price (string): lowest total price, in currency
     *   $max_price (string): highest total price, in currency
     *   $max_stops (string): most stops per leg (0 = direct only); omit for any
     *   $adults (integer): adult passengers (1-9)
     *   $children (integer): child passengers (0-8)
     *   $infants (integer): infant passengers, at most one per adult
     *   $cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
     *   $sort (string): order of the list: QUALITY (kiwi.com's best first, then the rest
     *     of what it has), PRICE (cheapest first) or DURATION (shortest first). One of:
     *     QUALITY, PRICE, DURATION
     *   $currency (string): price currency, 3-letter ISO code; min_price and max_price
     *     use it too
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function searchFlexible(?string $from = null, ?string $to = null, ?string $date_from = null, ?string $date_to = null, ?string $return_from = null, ?string $return_to = null, ?string $min_price = null, ?string $max_price = null, ?string $max_stops = null, ?int $adults = null, ?int $children = null, ?int $infants = null, ?string $cabin = null, ?string $sort = null, ?string $currency = null, ?int $max_age = null): array
    {
        return $this->get('/search-flexible', ['from' => $from, 'to' => $to, 'date_from' => $date_from, 'date_to' => $date_to, 'return_from' => $return_from, 'return_to' => $return_to, 'min_price' => $min_price, 'max_price' => $max_price, 'max_stops' => $max_stops, 'adults' => $adults, 'children' => $children, 'infants' => $infants, 'cabin' => $cabin, 'sort' => $sort, 'currency' => $currency, 'max_age' => $max_age]);
    }

    /**
     * Every itinerary kiwi.com has for up to 3 origins and 3 destinations over departure
     * (and return) date windows.
     *
     * Each itinerary names the origin and destination it matched, its fetch time and when
     * its quoted price expires. total_estimate counts them and total_exact says whether
     * none of the underlying searches was cut off.
     *
     * Each successful request uses 5 credits.
     *
     * An answer is kept up to 6 hours and given again to the same request; `age` (or the
     * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
     * `max_age=0` to read the site now.
     *
     * Parameters:
     *   $from (string): origin: one place or a comma list of up to 3 (BRU,CRL or
     *     LON,STN). Each item: a 3-letter upper-case code is an airport (else a metro city
     *     code such as LON), an upper-case 2-letter code a country (else a continent);
     *     otherwise a name of any place type, case and accent insensitive, or a search id
     *     from /places-any (Airport:CRL). Names containing a comma need their search id.
     *     Unclear items answer 400 with candidates
     *   $to (string): destination: one place or a comma list of up to 3, same rules, or
     *     'anywhere' alone
     *   $date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
     *     days from today
     *   $date_to (string): end of the departure window, YYYY-MM-DD, inclusive, at most
     *     92 days after date_from; defaults to date_from
     *   $return_from (string): start of the return window, YYYY-MM-DD; set it for a
     *     round trip, omit for one-way
     *   $return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults
     *     to return_from
     *   $departure_from (string): earliest local departure time of the outbound leg,
     *     HH:MM, at the first departure airport
     *   $departure_to (string): latest local departure time of the outbound leg, HH:MM
     *     inclusive (up to 24:00). A window cannot cross midnight
     *   $arrival_from (string): earliest local arrival time of the outbound leg, HH:MM,
     *     at the final arrival airport
     *   $arrival_to (string): latest local arrival time of the outbound leg, HH:MM
     *     inclusive (up to 24:00). A window cannot cross midnight
     *   $min_price (string): lowest total price, in currency
     *   $max_price (string): highest total price, in currency
     *   $max_stops (string): most stops per leg (0 = direct only); omit for any
     *   $adults (integer): adult passengers (1-9)
     *   $children (integer): child passengers (0-8)
     *   $infants (integer): infant passengers, at most one per adult
     *   $cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
     *   $sort (string): PRICE or DURATION sort all itineraries; QUALITY keeps kiwi.com's
     *     ranking inside each part of the search (the best of each first), then price. One
     *     of: QUALITY, PRICE, DURATION
     *   $currency (string): price currency, 3-letter ISO code; min_price and max_price
     *     use it too
     *   $max_age (integer): Serve a stored answer only when it was read at most this
     *     many seconds ago (0 to 86400); older, the site is read again. Without it a
     *     stored answer is served up to the operation's x-maviapi-stored-for seconds old.
     *     0 is refresh=true. Any other value is 400 invalid_max_age
     *
     * @return array<string, mixed>
     */
    public function searchMulti(?string $from = null, ?string $to = null, ?string $date_from = null, ?string $date_to = null, ?string $return_from = null, ?string $return_to = null, ?string $departure_from = null, ?string $departure_to = null, ?string $arrival_from = null, ?string $arrival_to = null, ?string $min_price = null, ?string $max_price = null, ?string $max_stops = null, ?int $adults = null, ?int $children = null, ?int $infants = null, ?string $cabin = null, ?string $sort = null, ?string $currency = null, ?int $max_age = null): array
    {
        return $this->get('/search-multi', ['from' => $from, 'to' => $to, 'date_from' => $date_from, 'date_to' => $date_to, 'return_from' => $return_from, 'return_to' => $return_to, 'departure_from' => $departure_from, 'departure_to' => $departure_to, 'arrival_from' => $arrival_from, 'arrival_to' => $arrival_to, 'min_price' => $min_price, 'max_price' => $max_price, 'max_stops' => $max_stops, 'adults' => $adults, 'children' => $children, 'infants' => $infants, 'cabin' => $cabin, 'sort' => $sort, 'currency' => $currency, 'max_age' => $max_age]);
    }

    /**
     * @param array<string, scalar|null> $params
     * @return array<string, mixed>
     */
    private function get(string $path, array $params): array
    {
        $query = [];
        foreach ($params as $name => $value) {
            if ($value === null) {
                continue;
            }
            $text = is_bool($value) ? ($value ? 'true' : 'false') : (string) $value;
            $token = '{' . $name . '}';
            if (str_contains($path, $token)) {
                $path = str_replace($token, rawurlencode($text), $path);
            } else {
                $query[$name] = $text;
            }
        }
        $curl = curl_init($this->baseUrl . $path . ($query ? '?' . http_build_query($query) : ''));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_USERAGENT => 'kiwi-unofficial-sdk/0.1.0 (php)',
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->apiKey, 'Accept: application/json'],
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            throw new ApiError(0, 'network_error', curl_error($curl));
        }
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $data = json_decode($body, true);
        if ($status >= 400) {
            $detail = is_array($data) ? $data : [];
            throw new ApiError(
                $status,
                (string) ($detail['error'] ?? 'http_error'),
                (string) ($detail['message'] ?? substr($body, 0, 200)),
            );
        }
        return is_array($data) ? $data : [];
    }
}
