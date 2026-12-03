-- Cadastral zoning (katastrální území), sourced from ČÚZK INSPIRE CPX (cp:zoning).
CREATE TABLE cadastral_zoning (
	code                VARCHAR(6) PRIMARY KEY,
	label               TEXT NOT NULL,
	administrative_unit TEXT NOT NULL
);

-- Cadastral parcels, sourced from ČÚZK INSPIRE CPX WFS (cp-ext:CadastralParcel).
CREATE TABLE cadastral_parcel (
	id              BIGSERIAL PRIMARY KEY,
	zoning_code     VARCHAR(6) NOT NULL REFERENCES cadastral_zoning (code),
	label           TEXT NOT NULL,
	area_value      INTEGER NOT NULL,
	land_type       VARCHAR(50),
	land_use        VARCHAR(50),
	geometry        geometry(Polygon, 5514) NOT NULL,
	inspire_id      TEXT NOT NULL UNIQUE,
	synchronized_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE INDEX cadastral_parcel_geometry_idx ON cadastral_parcel USING GIST (geometry);
CREATE INDEX cadastral_parcel_zoning_code_idx ON cadastral_parcel (zoning_code);
