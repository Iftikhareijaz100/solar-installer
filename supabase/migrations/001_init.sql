-- SolarRequests: contact requests and anonymous visit counts

create table if not exists public.contact_requests (
  id bigint generated always as identity primary key,
  created_at timestamptz not null default now(),
  name text not null check (char_length(name) between 1 and 80),
  company text not null check (char_length(company) between 1 and 120),
  phone text not null check (char_length(phone) between 10 and 20),
  city text not null check (char_length(city) between 1 and 60),
  team_size text check (char_length(team_size) <= 40),
  interest text check (char_length(interest) <= 60),
  message text check (char_length(message) <= 2000),
  consent boolean not null check (consent)
);

alter table public.contact_requests enable row level security;

-- Anonymous callers may only add rows. No select, update or delete.
drop policy if exists "anon can insert contact requests" on public.contact_requests;
create policy "anon can insert contact requests"
  on public.contact_requests for insert
  to anon
  with check (consent);

revoke all on public.contact_requests from anon, authenticated;
grant insert on public.contact_requests to anon;

create table if not exists public.page_visits (
  day date not null default (now() at time zone 'Asia/Karachi')::date,
  path text not null check (path ~ '^/[a-z0-9-]{0,40}$'),
  visits integer not null default 0,
  primary key (day, path)
);

alter table public.page_visits enable row level security;
revoke all on public.page_visits from anon, authenticated;

-- The only way to touch page_visits from outside: add one to today's count for a path.
create or replace function public.count_visit(p_path text)
returns void
language plpgsql
security definer
set search_path = ''
as $$
begin
  if p_path !~ '^/[a-z0-9-]{0,40}$' then
    return;
  end if;
  insert into public.page_visits (day, path, visits)
  values ((now() at time zone 'Asia/Karachi')::date, p_path, 1)
  on conflict (day, path) do update set visits = public.page_visits.visits + 1;
end;
$$;

revoke all on function public.count_visit(text) from public;
grant execute on function public.count_visit(text) to anon;
