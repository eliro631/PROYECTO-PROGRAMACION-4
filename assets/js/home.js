function createMovieText(tag, text, className) {
  const element = document.createElement(tag);
  element.textContent = text || '';
  if (className) element.className = className;
  return element;
}

function crearTarjetaPelicula(pelicula, preventa) {
  const isActive = pelicula.estado === 'activa';
  const card = document.createElement('a');
  card.className = 'movie-card-item';
  card.href = isActive
    ? `comprar-ticket.html?pelicula=${encodeURIComponent(pelicula.slug)}`
    : `detalle.html?pelicula=${encodeURIComponent(pelicula.slug)}`;
  card.title = `${isActive ? 'Comprar entradas para' : 'Ver detalles de'} ${pelicula.nombre}`;
  card.style.textDecoration = 'none';

  const poster = document.createElement('div');
  poster.className = 'movie-poster-box';
  const image = document.createElement('img');
  image.src = pelicula.imagen_url;
  image.alt = `Póster de ${pelicula.nombre}`;
  image.loading = 'lazy';
  image.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;object-fit:cover;';
  poster.append(image);

  const badges = document.createElement('div');
  badges.className = 'movie-top-badges';
  if (preventa) {
    badges.append(createMovieText('span', 'Preventa', 'movie-presale-badge'));
  } else {
    const rating = createMovieText(
      'span',
      pelicula.clasificacion,
      `movie-age-rating${pelicula.clasificacion === '+18' ? ' age-18' : ''}`
    );
    badges.append(rating);
  }
  badges.append(createMovieText('span', pelicula.duracion, 'movie-duration'));

  const overlay = document.createElement('div');
  overlay.className = 'movie-card-overlay';
  overlay.append(
    createMovieText('h4', pelicula.nombre),
    createMovieText('p', pelicula.genero)
  );
  poster.append(badges, overlay);
  card.append(poster);
  return card;
}

function actualizarHeroDesdeBaseDatos(peliculas, funciones) {
  const slides = Array.from(document.querySelectorAll('.hero-slide'));
  peliculas.slice(0, slides.length).forEach((pelicula, index) => {
    const slide = slides[index];
    const imageUrl = new URL(pelicula.imagen_url, window.location.href);
    if (!['http:', 'https:'].includes(imageUrl.protocol)) return;
    slide.style.backgroundImage =
      `linear-gradient(90deg, #0d0814 30%, rgba(13, 8, 20, 0.6) 65%, rgba(13, 8, 20, 0.15) 100%), url("${imageUrl.href}")`;
    const title = slide.querySelector('.banner-title');
    const subtitle = slide.querySelector('.banner-subtitle');
    const tagline = slide.querySelector('.banner-tagline');
    const dates = slide.querySelector('.banner-dates');
    const buyLink = slide.querySelector('.btn-banner-buy');
    const trailerLink = slide.querySelector('.btn-banner-trailer');
    const priceLabel = slide.querySelector('.banner-price-label');
    const price = slide.querySelector('.banner-price-value');
    if (title) title.textContent = pelicula.nombre;
    if (subtitle) subtitle.textContent = pelicula.estado === 'activa' ? 'En cartelera' : 'Próximamente';
    if (tagline) tagline.textContent = pelicula.sinopsis;
    if (dates) {
      const movieShows = funciones.filter((show) => show.pelicula_slug === pelicula.slug);
      dates.textContent = movieShows.length
        ? `Funciones: ${movieShows.map((show) => `${show.hora} (${show.tipo.toUpperCase()})`).join(' · ')}`
        : 'Próximamente en CinePleX';
    }
    if (buyLink) {
      buyLink.href = `comprar-ticket.html?pelicula=${encodeURIComponent(pelicula.slug)}`;
      buyLink.hidden = pelicula.estado !== 'activa';
    }
    if (trailerLink) {
      trailerLink.href = `detalle.html?pelicula=${encodeURIComponent(pelicula.slug)}`;
      trailerLink.hidden = !pelicula.trailer_id;
    }
    if (priceLabel) priceLabel.textContent = 'Entrada Normal';
    if (price) {
      price.textContent = pelicula.estado === 'activa'
        ? `$${Number(pelicula.precio_normal).toFixed(2)}`
        : 'Próximamente';
    }
  });
}

async function cargarCarteleraDesdeBaseDatos() {
  const grids = [
    document.getElementById('carteleraGrid'),
    document.getElementById('preventaGrid'),
    document.getElementById('proximamenteGrid')
  ];

  grids.forEach((grid) => {
    if (grid) grid.textContent = 'Cargando películas desde la cartelera…';
  });

  try {
    const response = await fetch('catalogo.php', {
      credentials: 'same-origin',
      cache: 'no-store'
    });
    const result = await response.json();
    if (!response.ok || !result.ok) throw new Error(result.message || 'No se pudo cargar la cartelera.');
    if (!Array.isArray(result.peliculas) || !Array.isArray(result.funciones)) {
      throw new Error('El catálogo devolvió información incompleta.');
    }

    const activeMovies = result.peliculas.filter((movie) => movie.estado === 'activa');
    const upcomingMovies = result.peliculas.filter((movie) => movie.estado === 'inactiva');
    actualizarHeroDesdeBaseDatos(activeMovies, result.funciones);
    [activeMovies, activeMovies, upcomingMovies].forEach((movies, index) => {
      const grid = grids[index];
      grid.replaceChildren();
      movies.forEach((movie) => grid.append(crearTarjetaPelicula(movie, index === 1)));
      if (!movies.length) grid.textContent = 'No hay películas disponibles.';
    });
  } catch (error) {
    grids.forEach((grid) => {
      if (grid) grid.textContent = error.message || 'No se pudo cargar la cartelera.';
    });
  }
}

document.addEventListener('DOMContentLoaded', cargarCarteleraDesdeBaseDatos);
