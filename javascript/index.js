// Unofficial Kiwi.com API client for JavaScript and TypeScript.
// Not affiliated with Kiwi.com. Endpoint reference: https://maviapi.com/apis/kiwi

export const DEMO_KEY = "mvk_test_playground_5f3c1a8d";

/** An error status answered by the API. */
export class ApiError extends Error {
  constructor(status, code, message) {
    super(`${status} ${code}: ${message}`);
    this.name = "ApiError";
    this.status = status;
    this.code = code;
  }
}

export class KiwiClient {
  /**
   * With no apiKey it uses the MAVIAPI_API_KEY environment variable, then the
   * shared demo key.
   */
  constructor({ apiKey, baseUrl, timeout = 120_000, fetch: fetcher } = {}) {
    const env = globalThis.process?.env ?? {};
    this.apiKey = apiKey || env.MAVIAPI_API_KEY || DEMO_KEY;
    let root = baseUrl || env.MAVIAPI_BASE_URL || "https://api.maviapi.com";
    while (root.endsWith("/")) root = root.slice(0, -1);
    this.baseUrl = root + "/v1/sites/kiwi";
    this.timeout = timeout;
    this.fetch = fetcher ?? ((...args) => globalThis.fetch(...args));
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
   */
  airportsNear(params = {}) {
    return this.request("/airports-near", params, []);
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
   */
  explore(params = {}) {
    return this.request("/explore", params, []);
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
   */
  exploreDetailed(params = {}) {
    return this.request("/explore-detailed", params, []);
  }

  /**
   * Kiwi locations of one type matching a name or IATA code, best match first.
   *
   * Each successful request uses 5 credits.
   *
   * An answer is kept up to 6 hours and given again to the same request; `age` (or the
   * `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
   * `max_age=0` to read the site now.
   */
  places(params = {}) {
    return this.request("/places", params, []);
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
   */
  placesAny(params = {}) {
    return this.request("/places-any", params, []);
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
   */
  placesById(params) {
    return this.request("/places/{id}", params, ["id"]);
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
   */
  revalidate(params = {}) {
    return this.request("/revalidate", params, []);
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
   */
  routes(params = {}) {
    return this.request("/routes", params, []);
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
   */
  search(params = {}) {
    return this.request("/search", params, []);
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
   */
  searchFlexible(params = {}) {
    return this.request("/search-flexible", params, []);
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
   */
  searchMulti(params = {}) {
    return this.request("/search-multi", params, []);
  }

  /** GET one endpoint path. Parameters named in the path go there, the rest in the query. */
  async request(path, params = {}, required = []) {
    for (const name of required) {
      if (params[name] == null) throw new TypeError(`Missing required parameter: ${name}`);
    }
    const query = new URLSearchParams();
    for (const [name, value] of Object.entries(params)) {
      if (value == null) continue;
      const token = `{${name}}`;
      if (path.includes(token)) path = path.replace(token, encodeURIComponent(String(value)));
      else query.set(name, String(value));
    }
    const search = query.toString();
    const response = await this.fetch(this.baseUrl + path + (search ? `?${search}` : ""), {
      headers: {
        Authorization: `Bearer ${this.apiKey}`,
        Accept: "application/json",
        "User-Agent": "kiwi-unofficial-sdk/0.1.0 (javascript)",
      },
      signal: AbortSignal.timeout(this.timeout),
    });
    const text = await response.text();
    let body = null;
    try {
      body = JSON.parse(text);
    } catch {}
    if (!response.ok) {
      throw new ApiError(response.status, body?.error ?? "http_error", body?.message ?? text.slice(0, 200));
    }
    return body;
  }
}
