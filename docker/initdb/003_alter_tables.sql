SET NAMES utf8mb4;
SET SESSION sql_mode = '';

create index idx_owner_id on ownerships (owner_id);
alter table owners add key idx_owner_name (last_name, first_name);
