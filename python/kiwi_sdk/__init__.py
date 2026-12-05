"""Unofficial Kiwi.com API client for Python.

Search and compare flights on Kiwi.com — itineraries with live prices, airlines, routes and departure/arrival times, plus location and route discovery.

Not affiliated with Kiwi.com. Endpoint reference: https://maviapi.com/apis/kiwi
"""

from __future__ import annotations

import json
import os
import urllib.error
import urllib.parse
import urllib.request
from typing import Any, Dict, Optional

__version__ = "0.1.0"
__all__ = ["KiwiClient", "ApiError", "DEMO_KEY"]

DEMO_KEY = "mvk_test_playground_5f3c1a8d"


class ApiError(Exception):
    """An error status answered by the API."""

    def __init__(self, status: int, code: str, message: str) -> None:
        super().__init__(f"{status} {code}: {message}")
        self.status = status
        self.code = code
        self.message = message


class KiwiClient:
    """Kiwi.com API client.

    With no api_key it uses the MAVIAPI_API_KEY environment variable, then the
    shared demo key.
    """

    def __init__(
        self,
        api_key: Optional[str] = None,
        *,
        base_url: Optional[str] = None,
        timeout: float = 120.0,
    ) -> None:
        self.api_key = api_key or os.environ.get("MAVIAPI_API_KEY") or DEMO_KEY
        root = base_url or os.environ.get("MAVIAPI_BASE_URL") or "https://api.maviapi.com"
        self.base_url = root.rstrip("/") + "/v1/sites/kiwi"
        self.timeout = timeout

    def airports_near(self, *, lat: Optional[float] = None, lon: Optional[float] = None, radius_km: Optional[float] = None, include_inactive: Optional[str] = None, limit: Optional[int] = None, offset: Optional[int] = None, fields: Optional[str] = None, cursor: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Airports within a radius of a point, nearest first, with distance, city, country,
        time zone and Kiwi popularity.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          lat (number): latitude of the point, decimal degrees
          lon (number): longitude of the point, decimal degrees
          radius_km (number): search radius in km (default 150, max 500)
          include_inactive (string): "true" also returns airports Kiwi sells no flights
            from (small airfields, military fields). One of: false, true
          limit (integer): Rows in one page, 1 to 50 (default 50)
          offset (integer): Rows to skip before the page starts (default 0)
          fields (string): Row fields to keep in a list answer, comma separated (at most
            50). A dot reaches into an object, or into each object of an array (venue.city).
            A name no row has is a 400 that lists the fields a row has
          cursor (string): pagination.next_cursor of the previous page, sent with the same
            other params: the next page of the same stored copy of the list, so a walk never
            skips or repeats a row when the cache refreshes or the site reorders. A cursor
            for other params is 400 invalid_cursor; a copy that is gone is 410
            cursor_expired (start again without cursor)
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/airports-near", {"lat": lat, "lon": lon, "radius_km": radius_km, "include_inactive": include_inactive, "limit": limit, "offset": offset, "fields": fields, "cursor": cursor, "max_age": max_age})

    def explore(self, *, from_: Optional[str] = None, to: Optional[str] = None, date_from: Optional[str] = None, date_to: Optional[str] = None, return_from: Optional[str] = None, return_to: Optional[str] = None, min_price: Optional[str] = None, max_price: Optional[str] = None, max_stops: Optional[str] = None, adults: Optional[int] = None, children: Optional[int] = None, infants: Optional[int] = None, sort: Optional[str] = None, currency: Optional[str] = None, expand: Optional[int] = None, limit: Optional[int] = None, offset: Optional[int] = None, fields: Optional[str] = None, cursor: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        The cheapest flight to every destination city from a place, like kiwi.com's
        'anywhere' search.

        One row per city, in the order of sort; the set of cities differs a little per sort.
        Round trips include nights and return date.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          from_ (string): origin. A 3-letter upper-case code is an airport (else a metro
            city code such as LON), an upper-case 2-letter code a country (else a continent
            such as EU); otherwise a name of any place type, case and accent insensitive, or
            a search id from /places-any (Airport:CRL, Country:TR). Unclear or unknown
            values answer 400 with candidates
          to (string): optional broad scope for the destinations: a country, subdivision,
            region or continent (code, name or search id); 'anywhere' for every destination
          date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
            days from today
          date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
            to date_from
          return_from (string): start of the return window, YYYY-MM-DD; set it for a round
            trip, omit for one-way
          return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
            return_from
          min_price (string): lowest price per destination, in currency
          max_price (string): highest price per destination, in currency
          max_stops (string): most stops per leg (0 = direct only); omit for any
          adults (integer): adult passengers (1-9)
          children (integer): child passengers (0-8)
          infants (integer): infant passengers, at most one per adult
          sort (string): which flight represents each city and the order of the cities:
            PRICE (cheapest first), POPULARITY (kiwi.com's popular destinations first),
            QUALITY, DURATION or DATE. The set of cities differs a little per sort. One of:
            PRICE, POPULARITY, QUALITY, DURATION, DATE
          currency (string): price currency, 3-letter ISO code; min_price and max_price
            use it too
          expand (integer): attach the top 3 itineraries (segments, airlines, booking
            link) to the destinations ranked 1 to N; 0 = none
          limit (integer): Rows in one page, 1 to 1000 (default 50)
          offset (integer): Rows to skip before the page starts (default 0)
          fields (string): Row fields to keep in a list answer, comma separated (at most
            50). A dot reaches into an object, or into each object of an array (venue.city).
            A name no row has is a 400 that lists the fields a row has
          cursor (string): pagination.next_cursor of the previous page, sent with the same
            other params: the next page of the same stored copy of the list, so a walk never
            skips or repeats a row when the cache refreshes or the site reorders. A cursor
            for other params is 400 invalid_cursor; a copy that is gone is 410
            cursor_expired (start again without cursor)
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/explore", {"from": from_, "to": to, "date_from": date_from, "date_to": date_to, "return_from": return_from, "return_to": return_to, "min_price": min_price, "max_price": max_price, "max_stops": max_stops, "adults": adults, "children": children, "infants": infants, "sort": sort, "currency": currency, "expand": expand, "limit": limit, "offset": offset, "fields": fields, "cursor": cursor, "max_age": max_age})

    def explore_detailed(self, *, from_: Optional[str] = None, to: Optional[str] = None, date_from: Optional[str] = None, date_to: Optional[str] = None, return_from: Optional[str] = None, return_to: Optional[str] = None, min_price: Optional[str] = None, max_price: Optional[str] = None, max_stops: Optional[str] = None, adults: Optional[int] = None, children: Optional[int] = None, infants: Optional[int] = None, sort: Optional[str] = None, currency: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        The cheapest flight to every destination city from a place, with that flight's
        details on every row.

        Same filters and destination fields as /explore. At most the first 200 cities. Round
        trips include the return leg.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          from_ (string): origin. A 3-letter upper-case code is an airport (else a metro
            city code such as LON), an upper-case 2-letter code a country (else a continent
            such as EU); otherwise a name of any place type, case and accent insensitive, or
            a search id from /places-any. Unclear or unknown values answer 400 with
            candidates
          to (string): optional broad scope for the destinations: a country, subdivision,
            region or continent (code, name or search id); 'anywhere' for every destination
          date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
            days from today
          date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
            to date_from
          return_from (string): start of the return window, YYYY-MM-DD; set it for a round
            trip, omit for one-way
          return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
            return_from
          min_price (string): lowest price per destination, in currency
          max_price (string): highest price per destination, in currency
          max_stops (string): most stops per leg (0 = direct only); omit for any
          adults (integer): adult passengers (1-9)
          children (integer): child passengers (0-8)
          infants (integer): infant passengers, at most one per adult
          sort (string): order of the cities (and which flight sets the destination
            price): PRICE (cheapest first), POPULARITY, QUALITY, DURATION or DATE. The
            flight on each row is that city's cheapest itinerary. One of: PRICE, POPULARITY,
            QUALITY, DURATION, DATE
          currency (string): price currency, 3-letter ISO code; min_price and max_price
            use it too
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/explore-detailed", {"from": from_, "to": to, "date_from": date_from, "date_to": date_to, "return_from": return_from, "return_to": return_to, "min_price": min_price, "max_price": max_price, "max_stops": max_stops, "adults": adults, "children": children, "infants": infants, "sort": sort, "currency": currency, "max_age": max_age})

    def places(self, *, q: Optional[str] = None, type: Optional[str] = None, limit: Optional[int] = None, offset: Optional[int] = None, fields: Optional[str] = None, cursor: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Kiwi locations of one type matching a name or IATA code, best match first.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          q (string): search term (place name or IATA code)
          type (string): location type to search: city, airport, country, region or
            subdivision. One of: city, airport, country, region, subdivision
          limit (integer): Rows in one page, 1 to 200 (default 50)
          offset (integer): Rows to skip before the page starts (default 0)
          fields (string): Row fields to keep in a list answer, comma separated (at most
            50). A dot reaches into an object, or into each object of an array (venue.city).
            A name no row has is a 400 that lists the fields a row has
          cursor (string): pagination.next_cursor of the previous page, sent with the same
            other params: the next page of the same stored copy of the list, so a walk never
            skips or repeats a row when the cache refreshes or the site reorders. A cursor
            for other params is 400 invalid_cursor; a copy that is gone is 410
            cursor_expired (start again without cursor)
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/places", {"q": q, "type": type, "limit": limit, "offset": offset, "fields": fields, "cursor": cursor, "max_age": max_age})

    def places_any(self, *, q: Optional[str] = None, type: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Kiwi locations of every type matching a name or code, best match first; each row has
        its country and a search_id for the flight searches.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          q (string): place name or code (case and accent insensitive)
          type (string): optional filter, one type or a comma list of city, airport,
            country, subdivision, region, continent, autonomous_territory, special,
            tourist_region. Omit for every type
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/places-any", {"q": q, "type": type, "max_age": max_age})

    def places_by_id(self, *, id: str, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        One Kiwi location by id or code: name, type, codes, city, country, region,
        continent, time zone, population and coordinates.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          id (string, required): a Kiwi location id: an airport code (CRL), a city id
            (london_gb), a country code (GB), a subdivision (FL_US), a continent (europe),
            or a search id (Airport:CRL, City:london_gb)
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/places/{id}", {"id": id, "max_age": max_age})

    def revalidate(self, *, id: Optional[str] = None, currency: Optional[str] = None, adults: Optional[int] = None, children: Optional[int] = None, infants: Optional[int] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Checks one itinerary from a search again before booking: still on sale, current
        total price and a fresh booking link.

        Never cached. Returns fetched_at and expires_at for the new quote.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          id (string): the itinerary id (`id`) of a search row, one-way or return
          currency (string): price currency, 3-letter ISO code; pass the currency of the
            original search to compare with quoted_price
          adults (integer): adult passengers (1-9)
          children (integer): child passengers (0-8)
          infants (integer): infant passengers, at most one per adult
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/revalidate", {"id": id, "currency": currency, "adults": adults, "children": children, "infants": infants, "max_age": max_age})

    def routes(self, *, page: Optional[int] = None, limit: Optional[int] = None, offset: Optional[int] = None, fields: Optional[str] = None, cursor: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Published city-pair routes (cheap-flights pages) from one of Kiwi's route sitemaps,
        in sitemap order.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          page (integer): which route sitemap to read, 0-based; Kiwi splits about 50k
            routes per file across many files
          limit (integer): Rows in one page, 1 to 200 (default 50)
          offset (integer): Rows to skip before the page starts (default 0)
          fields (string): Row fields to keep in a list answer, comma separated (at most
            50). A dot reaches into an object, or into each object of an array (venue.city).
            A name no row has is a 400 that lists the fields a row has
          cursor (string): pagination.next_cursor of the previous page, sent with the same
            other params: the next page of the same stored copy of the list, so a walk never
            skips or repeats a row when the cache refreshes or the site reorders. A cursor
            for other params is 400 invalid_cursor; a copy that is gone is 410
            cursor_expired (start again without cursor)
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/routes", {"page": page, "limit": limit, "offset": offset, "fields": fields, "cursor": cursor, "max_age": max_age})

    def search(self, *, from_: Optional[str] = None, to: Optional[str] = None, date: Optional[str] = None, return_date: Optional[str] = None, adults: Optional[int] = None, children: Optional[int] = None, infants: Optional[int] = None, cabin: Optional[str] = None, sort: Optional[str] = None, currency: Optional[str] = None, limit: Optional[int] = None, offset: Optional[int] = None, fields: Optional[str] = None, cursor: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Flight itineraries for one departure day (and optional return day): prices,
        airlines, segments, local and UTC times and booking links, as kiwi.com ranks them
        (at most 25 per search).

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          from_ (string): origin: place name, IATA code or Kiwi id (london, LHR,
            City:london_gb)
          to (string): destination: place name, IATA code or Kiwi id
          date (string): outbound departure date, YYYY-MM-DD; defaults to 30 days from
            today. A past date gives an empty list
          return_date (string): inbound departure date, YYYY-MM-DD; set it for a round
            trip, omit for one-way
          adults (integer): adult passengers (1-9)
          children (integer): child passengers (0-9)
          infants (integer): infant passengers (0-9, at most one per adult)
          cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
          sort (string): result ordering: QUALITY, PRICE or DURATION. One of: QUALITY,
            PRICE, DURATION
          currency (string): price currency (ISO code)
          limit (integer): Rows in one page, 1 to 200 (default 50)
          offset (integer): Rows to skip before the page starts (default 0)
          fields (string): Row fields to keep in a list answer, comma separated (at most
            50). A dot reaches into an object, or into each object of an array (venue.city).
            A name no row has is a 400 that lists the fields a row has
          cursor (string): pagination.next_cursor of the previous page, sent with the same
            other params: the next page of the same stored copy of the list, so a walk never
            skips or repeats a row when the cache refreshes or the site reorders. A cursor
            for other params is 400 invalid_cursor; a copy that is gone is 410
            cursor_expired (start again without cursor)
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/search", {"from": from_, "to": to, "date": date, "return_date": return_date, "adults": adults, "children": children, "infants": infants, "cabin": cabin, "sort": sort, "currency": currency, "limit": limit, "offset": offset, "fields": fields, "cursor": cursor, "max_age": max_age})

    def search_flexible(self, *, from_: Optional[str] = None, to: Optional[str] = None, date_from: Optional[str] = None, date_to: Optional[str] = None, return_from: Optional[str] = None, return_to: Optional[str] = None, min_price: Optional[str] = None, max_price: Optional[str] = None, max_stops: Optional[str] = None, adults: Optional[int] = None, children: Optional[int] = None, infants: Optional[int] = None, cabin: Optional[str] = None, sort: Optional[str] = None, currency: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Flight itineraries for departure (and optional return) date windows, with prices,
        airlines and booking links.

        At most cap (50) itineraries, in the order of sort. capped is true when kiwi.com had
        more for the search than were returned, so narrow the search (dates, places, price,
        stops) to see the rest.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          from_ (string): origin. A 3-letter upper-case code is an airport, searched
            together with the other airports of its metro area as kiwi.com does (IST also
            finds SAW), else a metro city code such as LON; an upper-case 2-letter code a
            country (else a continent such as EU); otherwise a name of any place type (city,
            airport, subdivision, country, region, continent), case and accent insensitive,
            or a search id from /places-any (Airport:CRL, Country:TR). Unclear or unknown
            values answer 400 with candidates
          to (string): destination, same rules as from, plus 'anywhere'
          date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
            days from today
          date_to (string): end of the departure window, YYYY-MM-DD, inclusive; defaults
            to date_from
          return_from (string): start of the return window, YYYY-MM-DD; set it for a round
            trip, omit for one-way
          return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
            return_from
          min_price (string): lowest total price, in currency
          max_price (string): highest total price, in currency
          max_stops (string): most stops per leg (0 = direct only); omit for any
          adults (integer): adult passengers (1-9)
          children (integer): child passengers (0-8)
          infants (integer): infant passengers, at most one per adult
          cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
          sort (string): order of the list: QUALITY (kiwi.com's best first, then the rest
            of what it has), PRICE (cheapest first) or DURATION (shortest first). One of:
            QUALITY, PRICE, DURATION
          currency (string): price currency, 3-letter ISO code; min_price and max_price
            use it too
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/search-flexible", {"from": from_, "to": to, "date_from": date_from, "date_to": date_to, "return_from": return_from, "return_to": return_to, "min_price": min_price, "max_price": max_price, "max_stops": max_stops, "adults": adults, "children": children, "infants": infants, "cabin": cabin, "sort": sort, "currency": currency, "max_age": max_age})

    def search_multi(self, *, from_: Optional[str] = None, to: Optional[str] = None, date_from: Optional[str] = None, date_to: Optional[str] = None, return_from: Optional[str] = None, return_to: Optional[str] = None, departure_from: Optional[str] = None, departure_to: Optional[str] = None, arrival_from: Optional[str] = None, arrival_to: Optional[str] = None, min_price: Optional[str] = None, max_price: Optional[str] = None, max_stops: Optional[str] = None, adults: Optional[int] = None, children: Optional[int] = None, infants: Optional[int] = None, cabin: Optional[str] = None, sort: Optional[str] = None, currency: Optional[str] = None, max_age: Optional[int] = None) -> Dict[str, Any]:
        """
        Every itinerary kiwi.com has for up to 3 origins and 3 destinations over departure
        (and return) date windows.

        Each itinerary names the origin and destination it matched, its fetch time and when
        its quoted price expires. total_estimate counts them and total_exact says whether
        none of the underlying searches was cut off.

        Each successful request uses 5 credits.

        An answer is kept up to 6 hours and given again to the same request; `age` (or the
        `Age` header) says how old it is. Send `max_age` in seconds for a younger one, or
        `max_age=0` to read the site now.

        Parameters:
          from_ (string): origin: one place or a comma list of up to 3 (BRU,CRL or
            LON,STN). Each item: a 3-letter upper-case code is an airport (else a metro city
            code such as LON), an upper-case 2-letter code a country (else a continent);
            otherwise a name of any place type, case and accent insensitive, or a search id
            from /places-any (Airport:CRL). Names containing a comma need their search id.
            Unclear items answer 400 with candidates
          to (string): destination: one place or a comma list of up to 3, same rules, or
            'anywhere' alone
          date_from (string): start of the departure window, YYYY-MM-DD; defaults to 30
            days from today
          date_to (string): end of the departure window, YYYY-MM-DD, inclusive, at most 92
            days after date_from; defaults to date_from
          return_from (string): start of the return window, YYYY-MM-DD; set it for a round
            trip, omit for one-way
          return_to (string): end of the return window, YYYY-MM-DD, inclusive; defaults to
            return_from
          departure_from (string): earliest local departure time of the outbound leg,
            HH:MM, at the first departure airport
          departure_to (string): latest local departure time of the outbound leg, HH:MM
            inclusive (up to 24:00). A window cannot cross midnight
          arrival_from (string): earliest local arrival time of the outbound leg, HH:MM,
            at the final arrival airport
          arrival_to (string): latest local arrival time of the outbound leg, HH:MM
            inclusive (up to 24:00). A window cannot cross midnight
          min_price (string): lowest total price, in currency
          max_price (string): highest total price, in currency
          max_stops (string): most stops per leg (0 = direct only); omit for any
          adults (integer): adult passengers (1-9)
          children (integer): child passengers (0-8)
          infants (integer): infant passengers, at most one per adult
          cabin (string): cabin class. One of: ECONOMY, PREMIUM_ECONOMY, BUSINESS, FIRST
          sort (string): PRICE or DURATION sort all itineraries; QUALITY keeps kiwi.com's
            ranking inside each part of the search (the best of each first), then price. One
            of: QUALITY, PRICE, DURATION
          currency (string): price currency, 3-letter ISO code; min_price and max_price
            use it too
          max_age (integer): Serve a stored answer only when it was read at most this many
            seconds ago (0 to 86400); older, the site is read again. Without it a stored
            answer is served up to the operation's x-maviapi-stored-for seconds old. 0 is
            refresh=true. Any other value is 400 invalid_max_age
        """
        return self._get("/search-multi", {"from": from_, "to": to, "date_from": date_from, "date_to": date_to, "return_from": return_from, "return_to": return_to, "departure_from": departure_from, "departure_to": departure_to, "arrival_from": arrival_from, "arrival_to": arrival_to, "min_price": min_price, "max_price": max_price, "max_stops": max_stops, "adults": adults, "children": children, "infants": infants, "cabin": cabin, "sort": sort, "currency": currency, "max_age": max_age})

    def _get(self, path: str, params: Dict[str, Any]) -> Dict[str, Any]:
        query = {}
        for name, value in params.items():
            if value is None:
                continue
            text = str(value).lower() if isinstance(value, bool) else str(value)
            token = "{" + name + "}"
            if token in path:
                path = path.replace(token, urllib.parse.quote(text, safe=""))
            else:
                query[name] = text
        url = self.base_url + path + ("?" + urllib.parse.urlencode(query) if query else "")
        request = urllib.request.Request(
            url,
            headers={
                "Authorization": "Bearer " + self.api_key,
                "Accept": "application/json",
                "User-Agent": "kiwi-unofficial-sdk/0.1.0 (python)",
            },
        )
        try:
            with urllib.request.urlopen(request, timeout=self.timeout) as response:
                return json.loads(response.read())
        except urllib.error.HTTPError as error:
            body = error.read().decode("utf-8", "replace")
            try:
                detail = json.loads(body)
            except ValueError:
                detail = None
            if not isinstance(detail, dict):
                detail = {}
            raise ApiError(
                error.code,
                str(detail.get("error", "http_error")),
                str(detail.get("message", body[:200])),
            ) from None
