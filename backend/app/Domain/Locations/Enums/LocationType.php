<?php

namespace App\Domain\Locations\Enums;

/** DATABASE-SCHEMA section 4 `locations.type`. */
enum LocationType: string
{
    case Customer = 'customer';
    case Supplier = 'supplier';
    case Warehouse = 'warehouse';
    case ProjectSite = 'project_site';
    case Vendor = 'vendor';
    case Other = 'other';
}
