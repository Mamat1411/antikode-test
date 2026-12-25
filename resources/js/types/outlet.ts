import type { Brand } from './brand';

export type Outlet = {
    id: string;
    brand_id: string;
    name: string;
    address: string;
    latitude: number | null;
    longitude: number | null;
    created_at: string;
    updated_at: string;
};

export type BrandOption = Pick<Brand, 'id' | 'name'>;

export type OutletWithBrand = Outlet & { brand: BrandOption };
