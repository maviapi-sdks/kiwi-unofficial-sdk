// Unofficial Kiwi.com API client for .NET.
// Not affiliated with Kiwi.com. Endpoint reference: https://maviapi.com/apis/kiwi

using System.Globalization;
using System.Net.Http.Headers;
using System.Text.Json;

namespace KiwiSdk;

/// <summary>An error status answered by the API.</summary>
public class ApiError : Exception
{
    public int Status { get; }
    public string Code { get; }

    public ApiError(int status, string code, string message) : base($"{status} {code}: {message}")
    {
        Status = status;
        Code = code;
    }
}

public class KiwiClient
{
    public const string DemoKey = "mvk_test_playground_5f3c1a8d";

    private readonly string _apiKey;
    private readonly string _baseUrl;
    private readonly HttpClient _http;

    /// <summary>
    /// With no apiKey it uses the MAVIAPI_API_KEY environment variable, then the
    /// shared demo key.
    /// </summary>
    public KiwiClient(string? apiKey = null, string? baseUrl = null, HttpClient? http = null)
    {
        _apiKey = First(apiKey, Environment.GetEnvironmentVariable("MAVIAPI_API_KEY"), DemoKey);
        var root = First(baseUrl, Environment.GetEnvironmentVariable("MAVIAPI_BASE_URL"), "https://api.maviapi.com");
        _baseUrl = root.TrimEnd('/') + "/v1/sites/kiwi";
        _http = http ?? new HttpClient { Timeout = TimeSpan.FromSeconds(120) };
    }

    // Airports within a radius of a point, nearest first, with distance, city, country,
    // time zone and Kiwi popularity.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   lat (number): latitude of the point, decimal degrees
    //   lon (number): longitude of the point, decimal degrees
    //   radius_km (number): search radius in km (default 150, max 500)
    //   include_inactive (string): "true" also returns airports Kiwi sells no flights
    //     from (small airfields, military fields). One of: false, true
    //   limit (integer): Rows in one page, 1 to 50 (default 50)
    //   offset (integer): Rows to skip before the page starts (default 0)
    //   fields (string): Row fields to keep in a list answer, comma separated (at most
    //     50). A dot reaches into an object, or into each object of an array (venue.city).
    //     A name no row has is a 400 that lists the fields a row has
    //   cursor (string): pagination.next_cursor of the previous page, sent with the same
    //     other params: the next page of the same stored copy of the list, so a walk never
    //     skips or repeats a row when the cache refreshes or the site reorders. A cursor
    //     for other params is 400 invalid_cursor; a copy that is gone is 410
    //     cursor_expired (start again without cursor)
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> AirportsNearAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/airports-near", parameters, cancellationToken);

    // The cheapest flight to every destination city from a place, like kiwi.com's
    // 'anywhere' search.
    //
    // One row per city, in the order of sort; the set of cities differs a little per sort.
    // Round trips include nights and return date.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   from (string): origin. A 3-letter upper-case code is an airport (else a metro
    //     city code such as LON), an upper-case 2-letter code a country (else a continent
    //     such as EU); otherwise a name of any place type, case and accent insensitive, or
    //     a search id from /places-any (Airport:CRL, Country:TR). Unclear or unknown
    //     values answer 400 with candidates
    //   to (string): optional broad scope for the destinations: a country, subdivision,
    //     region or continent (code, name or search id); 'anywhere' for every destination
    //   date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
    //     days from today
    //   date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
    //     to date_from
    //   return_from (string): start of the return window, YYYY-MM-DD; set it for a round
    //     trip, omit for one-way
    //   return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
    //     return_from
    //   min_price (string): lowest price per destination, in currency
    //   max_price (string): highest price per destination, in currency
    //   max_stops (string): most stops per leg (0 = direct only); omit for any
    //   adults (integer): adult passengers (1-9)
    //   children (integer): child passengers (0-8)
    //   infants (integer): infant passengers, at most one per adult
    //   sort (string): which flight represents each city and the order of the cities:
    //     PRICE (cheapest first), POPULARITY (kiwi.com's popular destinations first),
    //     QUALITY, DURATION or DATE. The set of cities differs a little per sort. One of:
    //     PRICE, POPULARITY, QUALITY, DURATION, DATE
    //   currency (string): price currency, 3-letter ISO code; min_price and max_price
    //     use it too
    //   expand (integer): attach the top 3 itineraries (segments, airlines, booking
    //     link) to the destinations ranked 1 to N; 0 = none
    //   limit (integer): Rows in one page, 1 to 1000 (default 50)
    //   offset (integer): Rows to skip before the page starts (default 0)
    //   fields (string): Row fields to keep in a list answer, comma separated (at most
    //     50). A dot reaches into an object, or into each object of an array (venue.city).
    //     A name no row has is a 400 that lists the fields a row has
    //   cursor (string): pagination.next_cursor of the previous page, sent with the same
    //     other params: the next page of the same stored copy of the list, so a walk never
    //     skips or repeats a row when the cache refreshes or the site reorders. A cursor
    //     for other params is 400 invalid_cursor; a copy that is gone is 410
    //     cursor_expired (start again without cursor)
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> ExploreAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/explore", parameters, cancellationToken);

    // The cheapest flight to every destination city from a place, with that flight's
    // details on every row.
    //
    // Same filters and destination fields as /explore. At most the first 200 cities. Round
    // trips include the return leg.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   from (string): origin. A 3-letter upper-case code is an airport (else a metro
    //     city code such as LON), an upper-case 2-letter code a country (else a continent
    //     such as EU); otherwise a name of any place type, case and accent insensitive, or
    //     a search id from /places-any. Unclear or unknown values answer 400 with
    //     candidates
    //   to (string): optional broad scope for the destinations: a country, subdivision,
    //     region or continent (code, name or search id); 'anywhere' for every destination
    //   date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
    //     days from today
    //   date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
    //     to date_from
    //   return_from (string): start of the return window, YYYY-MM-DD; set it for a round
    //     trip, omit for one-way
    //   return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
    //     return_from
    //   min_price (string): lowest price per destination, in currency
    //   max_price (string): highest price per destination, in currency
    //   max_stops (string): most stops per leg (0 = direct only); omit for any
    //   adults (integer): adult passengers (1-9)
    //   children (integer): child passengers (0-8)
    //   infants (integer): infant passengers, at most one per adult
    //   sort (string): order of the cities (and which flight sets the destination
    //     price): PRICE (cheapest first), POPULARITY, QUALITY, DURATION or DATE. The
    //     flight on each row is that city's cheapest itinerary. One of: PRICE, POPULARITY,
    //     QUALITY, DURATION, DATE
    //   currency (string): price currency, 3-letter ISO code; min_price and max_price
    //     use it too
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> ExploreDetailedAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/explore-detailed", parameters, cancellationToken);

    // Kiwi locations of one type matching a name or IATA code, best match first.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   q (string): search term (place name or IATA code)
    //   type (string): location type to search: city, airport, country, region or
    //     subdivision. One of: city, airport, country, region, subdivision
    //   limit (integer): Rows in one page, 1 to 200 (default 50)
    //   offset (integer): Rows to skip before the page starts (default 0)
    //   fields (string): Row fields to keep in a list answer, comma separated (at most
    //     50). A dot reaches into an object, or into each object of an array (venue.city).
    //     A name no row has is a 400 that lists the fields a row has
    //   cursor (string): pagination.next_cursor of the previous page, sent with the same
    //     other params: the next page of the same stored copy of the list, so a walk never
    //     skips or repeats a row when the cache refreshes or the site reorders. A cursor
    //     for other params is 400 invalid_cursor; a copy that is gone is 410
    //     cursor_expired (start again without cursor)
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> PlacesAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/places", parameters, cancellationToken);

    // Kiwi locations of every type matching a name or code, best match first; each row has
    // its country and a search_id for the flight searches.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   q (string): place name or code (case and accent insensitive)
    //   type (string): optional filter, one type or a comma list of city, airport,
    //     country, subdivision, region, continent, autonomous_territory, special,
    //     tourist_region. Omit for every type
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> PlacesAnyAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/places-any", parameters, cancellationToken);

    // One Kiwi location by id or code: name, type, codes, city, country, region,
    // continent, time zone, population and coordinates.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   id (string, required): a Kiwi location id: an airport code (CRL), a city id
    //     (london_gb), a country code (GB), a subdivision (FL_US), a continent (europe),
    //     or a search id (Airport:CRL, City:london_gb)
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> PlacesByIdAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/places/{id}", parameters, cancellationToken, "id");

    // Checks one itinerary from a search again before booking: still on sale, current
    // total price and a fresh booking link.
    //
    // Never cached. Returns fetched_at and expires_at for the new quote.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   id (string): the itinerary id (`id`) of a search row, one-way or return
    //   currency (string): price currency, 3-letter ISO code; pass the currency of the
    //     original search to compare with quoted_price
    //   adults (integer): adult passengers (1-9)
    //   children (integer): child passengers (0-8)
    //   infants (integer): infant passengers, at most one per adult
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> RevalidateAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/revalidate", parameters, cancellationToken);

    // Published city-pair routes (cheap-flights pages) from one of Kiwi's route sitemaps,
    // in sitemap order.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   page (integer): which route sitemap to read, 0-based; Kiwi splits about 50k
    //     routes per file across many files
    //   limit (integer): Rows in one page, 1 to 200 (default 50)
    //   offset (integer): Rows to skip before the page starts (default 0)
    //   fields (string): Row fields to keep in a list answer, comma separated (at most
    //     50). A dot reaches into an object, or into each object of an array (venue.city).
    //     A name no row has is a 400 that lists the fields a row has
    //   cursor (string): pagination.next_cursor of the previous page, sent with the same
    //     other params: the next page of the same stored copy of the list, so a walk never
    //     skips or repeats a row when the cache refreshes or the site reorders. A cursor
    //     for other params is 400 invalid_cursor; a copy that is gone is 410
    //     cursor_expired (start again without cursor)
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> RoutesAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/routes", parameters, cancellationToken);

    // Flight itineraries for one departure day (and optional return day): prices,
    // airlines, segments, local and UTC times and booking links, as kiwi.com ranks them
    // (at most 25 per search).
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   from (string): origin: place name, IATA code or Kiwi id (london, LHR,
    //     City:london_gb)
    //   to (string): destination: place name, IATA code or Kiwi id
    //   date (string): outbound departure date, YYYY-MM-DD; defaults to 30 days from
    //     today. A past date gives an empty list
    //   return_date (string): inbound departure date, YYYY-MM-DD; set it for a round
    //     trip, omit for one-way
    //   adults (integer): adult passengers (1-9)
    //   children (integer): child passengers (0-9)
    //   infants (integer): infant passengers (0-9, at most one per adult)
    //   cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
    //   sort (string): result ordering: QUALITY, PRICE or DURATION. One of: QUALITY,
    //     PRICE, DURATION
    //   currency (string): price currency (ISO code)
    //   limit (integer): Rows in one page, 1 to 200 (default 50)
    //   offset (integer): Rows to skip before the page starts (default 0)
    //   fields (string): Row fields to keep in a list answer, comma separated (at most
    //     50). A dot reaches into an object, or into each object of an array (venue.city).
    //     A name no row has is a 400 that lists the fields a row has
    //   cursor (string): pagination.next_cursor of the previous page, sent with the same
    //     other params: the next page of the same stored copy of the list, so a walk never
    //     skips or repeats a row when the cache refreshes or the site reorders. A cursor
    //     for other params is 400 invalid_cursor; a copy that is gone is 410
    //     cursor_expired (start again without cursor)
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> SearchAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/search", parameters, cancellationToken);

    // Flight itineraries for departure (and optional return) date windows, with prices,
    // airlines and booking links.
    //
    // At most cap (50) itineraries, in the order of sort. capped is true when kiwi.com had
    // more for the search than were returned, so narrow the search (dates, places, price,
    // stops) to see the rest.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   from (string): origin. A 3-letter upper-case code is an airport, searched
    //     together with the other airports of its metro area as kiwi.com does (IST also
    //     finds SAW), else a metro city code such as LON; an upper-case 2-letter code a
    //     country (else a continent such as EU); otherwise a name of any place type (city,
    //     airport, subdivision, country, region, continent), case and accent insensitive,
    //     or a search id from /places-any (Airport:CRL, Country:TR). Unclear or unknown
    //     values answer 400 with candidates
    //   to (string): destination, same rules as from, plus 'anywhere'
    //   date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
    //     days from today
    //   date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
    //     to date_from
    //   return_from (string): start of the return window, YYYY-MM-DD; set it for a round
    //     trip, omit for one-way
    //   return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
    //     return_from
    //   min_price (string): lowest total price, in currency
    //   max_price (string): highest total price, in currency
    //   max_stops (string): most stops per leg (0 = direct only); omit for any
    //   adults (integer): adult passengers (1-9)
    //   children (integer): child passengers (0-8)
    //   infants (integer): infant passengers, at most one per adult
    //   cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
    //   sort (string): order of the list: QUALITY (kiwi.com's best first, then the rest
    //     of what it has), PRICE (cheapest first) or DURATION (shortest first). One of:
    //     QUALITY, PRICE, DURATION
    //   currency (string): price currency, 3-letter ISO code; min_price and max_price
    //     use it too
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> SearchFlexibleAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/search-flexible", parameters, cancellationToken);

    // Every itinerary kiwi.com has for up to 3 origins and 3 destinations over departure
    // (and return) date windows.
    //
    // Each itinerary names the origin and destination it matched, its fetch time and when
    // its quoted price expires. total_estimate counts them and total_exact says whether
    // none of the underlying searches was cut off.
    //
    // Each successful request uses 5 credits.
    //
    // An answer is kept up to 6 hours and given again to the same request; `age` (or the
    // `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
    // `max_age=0` to read the site now.
    //
    // Parameters:
    //   from (string): origin: one place or a comma list of up to 3 (BRU,CRL or
    //     LON,STN). Each item: a 3-letter upper-case code is an airport (else a metro city
    //     code such as LON), an upper-case 2-letter code a country (else a continent);
    //     otherwise a name of any place type, case and accent insensitive, or a search id
    //     from /places-any (Airport:CRL). Names containing a comma need their search id.
    //     Unclear items answer 400 with candidates
    //   to (string): destination: one place or a comma list of up to 3, same rules, or
    //     'anywhere' alone
    //   date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
    //     days from today
    //   date_to (string): end of the departure window, YYYY-MM-DD, inclusive, at most 92
    //     days after date_from; defaults to date_from
    //   return_from (string): start of the return window, YYYY-MM-DD; set it for a round
    //     trip, omit for one-way
    //   return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
    //     return_from
    //   departure_from (string): earliest local departure time of the outbound leg,
    //     HH:MM, at the first departure airport
    //   departure_to (string): latest local departure time of the outbound leg, HH:MM
    //     inclusive (up to 24:00). A window cannot cross midnight
    //   arrival_from (string): earliest local arrival time of the outbound leg, HH:MM,
    //     at the final arrival airport
    //   arrival_to (string): latest local arrival time of the outbound leg, HH:MM
    //     inclusive (up to 24:00). A window cannot cross midnight
    //   min_price (string): lowest total price, in currency
    //   max_price (string): highest total price, in currency
    //   max_stops (string): most stops per leg (0 = direct only); omit for any
    //   adults (integer): adult passengers (1-9)
    //   children (integer): child passengers (0-8)
    //   infants (integer): infant passengers, at most one per adult
    //   cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
    //   sort (string): PRICE or DURATION sort all itineraries; QUALITY keeps kiwi.com's
    //     ranking inside each part of the search (the best of each first), then price. One
    //     of: QUALITY, PRICE, DURATION
    //   currency (string): price currency, 3-letter ISO code; min_price and max_price
    //     use it too
    //   max_age (integer): Serve a stored answer only when it was read at most this many
    //     seconds ago (0 to 86400); older, the site is read again. Without it a stored
    //     answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
    //     refresh=true. Any other value is 400 invalid_max_age
    public Task<JsonElement> SearchMultiAsync(IDictionary<string, object?> parameters, CancellationToken cancellationToken = default) =>
        GetAsync("/search-multi", parameters, cancellationToken);

    private static string First(params string?[] values) => values.First(value => !string.IsNullOrEmpty(value))!;

    private async Task<JsonElement> GetAsync(string path, IDictionary<string, object?> parameters, CancellationToken cancellationToken, params string[] required)
    {
        foreach (var name in required)
        {
            if (!parameters.TryGetValue(name, out var given) || given is null)
            {
                throw new ArgumentException($"Missing required parameter: {name}");
            }
        }
        var query = new List<string>();
        foreach (var (name, value) in parameters)
        {
            if (value is null)
            {
                continue;
            }
            var text = value switch
            {
                bool flag => flag ? "true" : "false",
                IFormattable number => number.ToString(null, CultureInfo.InvariantCulture),
                _ => value.ToString() ?? "",
            };
            var token = "{" + name + "}";
            if (path.Contains(token))
            {
                path = path.Replace(token, Uri.EscapeDataString(text));
            }
            else
            {
                query.Add(Uri.EscapeDataString(name) + "=" + Uri.EscapeDataString(text));
            }
        }
        var url = _baseUrl + path + (query.Count > 0 ? "?" + string.Join("&", query) : "");
        using var request = new HttpRequestMessage(HttpMethod.Get, url);
        request.Headers.Authorization = new AuthenticationHeaderValue("Bearer", _apiKey);
        request.Headers.Accept.ParseAdd("application/json");
        request.Headers.UserAgent.ParseAdd("kiwi-unofficial-sdk/0.1.0 (csharp)");
        using var response = await _http.SendAsync(request, cancellationToken);
        var body = await response.Content.ReadAsStringAsync(cancellationToken);
        JsonElement? data = null;
        try
        {
            using var document = JsonDocument.Parse(body);
            data = document.RootElement.Clone();
        }
        catch (JsonException)
        {
        }
        if (response.IsSuccessStatusCode && data is JsonElement result)
        {
            return result;
        }
        string Field(string name, string fallback) =>
            data is { ValueKind: JsonValueKind.Object } detail && detail.TryGetProperty(name, out var field) && field.ValueKind == JsonValueKind.String
                ? field.GetString()!
                : fallback;
        throw new ApiError((int)response.StatusCode, Field("error", "http_error"), Field("message", body.Length > 200 ? body[..200] : body));
    }
}
