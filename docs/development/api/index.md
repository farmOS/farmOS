# API

farmOS provides an API that other applications and systems can use to read and
write records via HTTP requests.

## Install

Install the farmOS API module (`farm_api`) to enable API endpoints.

## Client Libraries

Client libraries are available for interacting with the farmOS API:

- [farmOS.js](https://github.com/farmOS/farmOS.js) - [documentation](https://farmos.org/development/farmos-js/)
- [farmOS.py](https://github.com/farmOS/farmOS.py) - [documentation](https://farmos.org/development/farmos-py/)

## JSON:API

farmOS adheres to the [JSON:API](https://jsonapi.org/) specification for
defining API resources and uses the [JSON:API](https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module)
module included with Drupal core.

Refer to the Drupal JSON:API [documentation](https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module)
for all features including:

- [Core concepts](https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module/core-concepts)
- [Filtering](https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module/filtering)
- [Pagination](https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module/pagination)
- [Sorting](https://www.drupal.org/docs/core-modules-and-themes/core-modules/jsonapi-module/sorting)
- and many more.

### Endpoints

farmOS uses the `/api` path prefix for all JSON:API endpoints.

A root `/api` endpoint provides information meta information about the
authenticated user and the farmOS server:

```json
  "meta": {
    "links": {
      "me": {
        "meta": {
          "id": "e437f724-45cd-4c36-852b-e91f7daec5fd"
        },
        "href": "https://farmos.site/api/user/user/e437f724-45cd-4c36-852b-e91f7daec5fd"
      }
    },
    "farm": {
      "name": "Farm Name",
      "url": "https://farmos.site",
      "version": "4.x",
      "system_of_measurement": "metric"
    }
  }
```

The root `/api` endpoint also provides a `links` object that describes all
the available resource types and their endpoints. These follow a URL pattern of
`/api/[entity-type]/[bundle]`.

For example: `/api/log/activity`

"Bundles" are "sub-types" that can have different sets (bundles) of fields on
them. For example, a "Seeding Log" and a "Harvest Log" will collect different
information, but both are "Logs" (events).

### IDs

farmOS assigns [UUIDs](https://en.wikipedia.org/wiki/Universally_unique_identifier)
(universally unique identifiers) to all resources, and uses them in the API.

### Geometry

farmOS uses Well-Known Text (WKT) for geometry values. In a WKT point,
longitude comes first, followed by a space and then latitude.

To create a fixed Structure Asset at 122.5° W, 45.5° N, send a
`POST` request to `/api/asset/structure` with the following JSON body.
The negative longitude indicates a point west of the prime meridian.

```json
{
  "data": {
    "type": "asset--structure",
    "attributes": {
      "name": "Pump house",
      "structure_type": "other",
      "is_fixed": true,
      "intrinsic_geometry": "POINT (-122.5 45.5)"
    }
  }
}
```

In the response, read the Asset's current geometry from
`data.attributes.geometry.value`. For a fixed Asset, this is the WKT you
sent in `intrinsic_geometry`. For a movable Asset, farmOS determines the
current geometry from [movement Logs](../../model/logic/location.md#movable-assets).

## JSON Schema

[JSON Schema](https://json-schema.org/) is used to describe the available API
resources.

To begin exploring the farmOS API schema, visit `/api/schema`. From there, you
can traverse a graph of interconnected schemas describing the entire API.
